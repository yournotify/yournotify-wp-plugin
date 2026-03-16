<?php
if (!defined('ABSPATH')) exit;

class Yournotify_Mailer {
    public static function bootstrap() {
        add_filter('pre_wp_mail', [__CLASS__,'intercept'], 9, 2);
    }

    protected static function get_from_defaults() {
        return [
            'email' => get_option('yournotify_from_email', get_option('admin_email')),
            'name'  => get_option('yournotify_from_name', get_bloginfo('name')),
        ];
    }

    public static function intercept($null, $atts) {
        $api_key = get_option('yournotify_api_key');
        $mode = get_option('yournotify_mail_mode','api');
        $fallback = get_option('yournotify_fallback_enable',0);
        if ($mode === 'smtp') return $null; // direct SMTP mode -> let SMTP class handle
        if (!$api_key) return $null; // not configured -> let SMTP or default handle

        $to      = (array)($atts['to'] ?? []);
        $subject = $atts['subject'] ?? '';
        $message = $atts['message'] ?? '';
        $headers = (array)($atts['headers'] ?? []);
        $attachments = (array)($atts['attachments'] ?? []);

        $from = self::get_from_defaults();
        $replyTo=null; $cc=[]; $bcc=[]; $contentType = 'text/html';
        $template_id = null;

        foreach ($headers as $h) {
            $h = trim((string)$h);
            if (stripos($h,'from:')===0) {
                $line = trim(substr($h,5));
                if (preg_match('/^(.*)<(.+@.+)>$/',$line,$m)) { $from['name']=trim(trim($m[1],"\"' ")); $from['email']=trim($m[2]); }
                elseif (strpos($line,'@')!==false) { $from['email']=$line; }
            } elseif (stripos($h,'reply-to:')===0) {
                $replyTo = trim(substr($h,9));
            } elseif (stripos($h,'cc:')===0) {
                $cc = array_merge($cc, array_map('trim', explode(',', trim(substr($h,3)))));
            } elseif (stripos($h,'bcc:')===0) {
                $bcc = array_merge($bcc, array_map('trim', explode(',', trim(substr($h,4)))));
            } elseif (stripos($h,'content-type:')===0 && stripos($h,'text/plain')!==false) {
                $contentType = 'text/plain';
            } elseif (stripos($h,'x-yn-template:')===0) {
                $template_id = absint(trim(substr($h, strlen('x-yn-template:'))));
            }
        }

        // Template override (CPT 'yn_template')
        if ($template_id) {
            $post = get_post($template_id);
            if ($post && $post->post_type==='yn_template') {
                $message = apply_filters('the_content', $post->post_content);
                $contentType = 'text/html';
            }
        }

        $payload = [
            'from' => ['email'=>$from['email'],'name'=>$from['name']],
            'to'   => $to,
            'subject' => $subject,
        ];
        if ($contentType === 'text/plain') $payload['text'] = wp_strip_all_tags($message);
        else $payload['html'] = $message;
        if ($replyTo) $payload['reply_to'] = ['email'=>$replyTo];
        if ($cc)  $payload['cc']  = array_map(fn($e)=>['email'=>$e], $cc);
        if ($bcc) $payload['bcc'] = array_map(fn($e)=>['email'=>$e], $bcc);

        if (!empty($attachments)) {
            $files=[];
            foreach ($attachments as $path) {
                if (is_readable($path)) $files[] = ['filename'=>basename($path), 'content'=>base64_encode(file_get_contents($path))];
            }
            if ($files) $payload['attachments'] = $files;
        }



        // Build Campaign payload expected by /campaigns/email
        $site_name = get_bloginfo('name');
        $campaign = [
            'name'    => ($from['name'] ?: ($site_name ?: 'WordPress User')),
            'subject' => $subject,
            'from'    => $from['email'],
            'status'  => 'running',
            'channel' => 'email',
        ];
        // Body mapping
        if ($contentType === 'text/plain') {
            $campaign['text'] = wp_strip_all_tags($message);
        } else {
            $campaign['html'] = $message;
            // Also include text fallback
            $campaign['text'] = wp_strip_all_tags($message);
        }
        // Lists: map TO only; no CC/BCC per spec
        $lists = [];
        foreach ($to as $addr) {
            $lists[] = ['name' => $addr, 'email' => $addr];
        }
        $campaign['lists'] = $lists;

        $envelope = [
            'from_email' => $from['email'],
            'from_name'  => $from['name'],
            'to'         => $to, // array of recipient emails
            'cc'         => $cc,
            'bcc'        => $bcc,
            'subject'    => $subject,
        ];
        if ($contentType === 'text/plain') { $envelope['text'] = wp_strip_all_tags($message); }
        else { $envelope['html'] = $message; }
        if ($replyTo) { $envelope['reply_to'] = $replyTo; }
        if (!empty($attachments)) {
            $files=[];
            foreach ($attachments as $path) {
                if (is_readable($path)) $files[] = ['filename'=>basename($path), 'content'=>base64_encode(file_get_contents($path)), 'encoding'=>'base64'];
            }
            if ($files) $envelope['attachments'] = $files;
        }

        // Insert log as queued
        $log_id = Yournotify_Logs::insert_log([
            'to_email' => implode(',', $to),
            'subject'  => $subject,
            'status'   => 'queued',
            'meta'     => ['headers'=>$headers]
        ]);

        // Try SDK first, else fallback to HTTPS via wp_remote_post
        $resp = null; $ok = false; $msg_id = null; $code = null; $status = 'sent';

        if (class_exists('Yournotify\Client')) {
            try {
                $client = new Yournotify\Client($api_key);
                $resp = $client->sendEmail(isset($envelope)?$envelope:$payload);
                if (is_array($resp)) { $msg_id = $resp['id'] ?? null; $status = $resp['status'] ?? 'sent'; }
                elseif (is_object($resp)) { $msg_id = $resp->id ?? null; $status = $resp->status ?? 'sent'; }
                $ok = true; $code = 200;
            } catch (\Throwable $e) {
                // fall through to HTTP
            }
        }

        if (!$ok) {
            $endpoint = defined('YOURNOTIFY_API_ENDPOINT') ? YOURNOTIFY_API_ENDPOINT : apply_filters('yournotify/api_endpoint','https://api.yournotify.com/campaigns/email');
            $r = wp_remote_post($endpoint, [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer ' . $api_key,
                ],
                'timeout' => 20,
                'body'    => wp_json_encode(isset($campaign)?$campaign:$payload),
            ]);
            if (!is_wp_error($r)) {
                $code = wp_remote_retrieve_response_code($r);
                $body = json_decode(wp_remote_retrieve_body($r), true);
                $msg_id = $body['id'] ?? ($body['data']['id'] ?? null);
                $status = $body['status'] ?? ($code>=200 && $code<300 ? 'sent' : 'error');
                $ok = ($code>=200 && $code<300);
                $resp = $body;
            } else {
                Yournotify_Logs::update_log($log_id, ['status'=>'error','error'=>$r->get_error_message()]);
                if ($fallback) { return $null; } // allow SMTP fallback
                return $null;
            }
        }

        if (!$ok && $fallback) { return $null; }

        Yournotify_Logs::update_log($log_id, [
            'status' => $status,
            'message_id' => $msg_id,
            'response_code' => $code ?: 200,
            'meta' => wp_json_encode(['payload'=>$payload,'resp'=>$resp])
        ]);

        return true; // short-circuit wp_mail
    }
}

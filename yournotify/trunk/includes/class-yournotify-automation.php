<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

class Yournotify_Automation {
    public function __construct() {
        add_action('admin_menu', array($this, 'add_automation_menu'));
        add_action('admin_init', array($this, 'register_automation_settings'));
        add_action('yournotify_run_automation_step', array($this, 'run_automation_step'), 10, 2);
    }

    public function add_automation_menu() {
        add_submenu_page(
            'yournotify-settings',
            'Automation Workflows',
            'Automation',
            'manage_options',
            'yournotify-automation',
            array($this, 'render_automation_page')
        );
    }

    public function register_automation_settings() {
        register_setting('yournotify_automation_settings_group', 'yournotify_automation_workflows');
    }

    public function render_automation_page() {
        ?>
        <div class="wrap">
            <h1>Automation Workflows</h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('yournotify_automation_settings_group');
                do_settings_sections('yournotify-automation');
                submit_button();
                ?>
            </form>
            <button id="yournotify-add-workflow" class="btn btn-primary mt-3">Add Workflow</button>
            <div id="yournotify-workflows" class="mt-3">
                <?php
                $workflows = get_option('yournotify_automation_workflows', array());
                foreach ($workflows as $workflow) {
                    echo '<div class="workflow">';
                    echo '<h3>' . esc_html($workflow['name']) . '</h3>';
                    echo '<pre>' . esc_html(json_encode($workflow, JSON_PRETTY_PRINT)) . '</pre>';
                    echo '</div>';
                }
                ?>
            </div>
            <script>
                jQuery(document).ready(function($) {
                    $('#yournotify-add-workflow').on('click', function(e) {
                        e.preventDefault();
                        var workflowName = prompt('Enter workflow name:');
                        if (workflowName) {
                            var workflows = <?php echo json_encode($workflows); ?>;
                            workflows.push({ name: workflowName, steps: [] });
                            $.post('<?php echo admin_url('admin-ajax.php'); ?>', {
                                action: 'yournotify_save_workflows',
                                workflows: workflows
                            }, function(response) {
                                location.reload();
                            });
                        }
                    });
                });
            </script>
        </div>
        <?php
    }

    public function run_automation_step($workflow_id, $step) {
        $workflows = get_option('yournotify_automation_workflows', array());
        if (!isset($workflows[$workflow_id])) {
            return;
        }

        $workflow = $workflows[$workflow_id];
        if (!isset($workflow['steps'][$step])) {
            return;
        }

        $current_step = $workflow['steps'][$step];
        $next_step = $step + 1;

        if ($current_step['type'] === 'email') {
            $email = new Yournotify_Email();
            $email->send_email(
                $current_step['name'] ?? $current_step['subject'] ?? 'Automation Email',
                $current_step['subject'] ?? 'Automation Email',
                $current_step['html'] ?? wpautop($current_step['message'] ?? ''),
                $current_step['text'] ?? ($current_step['message'] ?? ''),
                $current_step['status'] ?? 'running',
                get_option('yournotify_from_email'),
                $current_step['to'] ?? '',
                $current_step['recipient_name'] ?? '',
                $current_step['attribs'] ?? array()
            );
        } elseif ($current_step['type'] === 'sms') {
            $sms = new Yournotify_SMS();
            $sms->send_sms(
                $current_step['name'] ?? $current_step['subject'] ?? 'Automation SMS',
                $current_step['subject'] ?? '',
                $current_step['message'] ?? '',
                $current_step['status'] ?? 'running',
                get_option('yournotify_from_sender_id'),
                $current_step['to'] ?? '',
                $current_step['recipient_name'] ?? '',
                $current_step['attribs'] ?? array()
            );
        }

        if (isset($workflow['steps'][$next_step])) {
            wp_schedule_single_event(time() + $current_step['delay'], 'yournotify_run_automation_step', array($workflow_id, $next_step));
        }
    }
}

new Yournotify_Automation();
?>
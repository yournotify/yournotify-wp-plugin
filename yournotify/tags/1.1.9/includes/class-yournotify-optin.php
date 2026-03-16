<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

class Yournotify_Optin {
    public function __construct() {
        add_action('init', array($this, 'register_shortcodes'));
        add_action('wp_ajax_yournotify_subscribe', array($this, 'handle_subscription'));
        add_action('wp_ajax_nopriv_yournotify_subscribe', array($this, 'handle_subscription'));
    }

    public function register_shortcodes() {
        add_shortcode('yournotify_optin_form', array($this, 'render_optin_form'));
    }

    public function render_optin_form() {
        ob_start();
        ?>
        <form id="yournotify-optin-form" class="needs-validation" novalidate>
            <div class="mb-3">
                <label for="yournotify_name" class="form-label">Name:</label>
                <input type="text" id="yournotify_name" name="yournotify_name" class="form-control" required>
            </div>
            <div class="mb-3">
                <label for="yournotify_email" class="form-label">Email:</label>
                <input type="email" id="yournotify_email" name="yournotify_email" class="form-control">
            </div>
            <div class="mb-3">
                <label for="yournotify_telephone" class="form-label">Telephone:</label>
                <input type="tel" id="yournotify_telephone" name="yournotify_telephone" class="form-control">
            </div>
            <button type="submit" class="w-100">Subscribe</button>
        </form>
        <div id="yournotify-optin-message" class="mt-3"></div>
        <script>
            jQuery(document).ready(function($) {
                $('#yournotify-optin-form').on('submit', function(e) {
                    e.preventDefault();
                    var email = $('#yournotify_email').val();
                    var telephone = $('#yournotify_telephone').val();
                    if (!email && !telephone) {
                        $('#yournotify-optin-message').html('<div class="alert alert-danger">Please provide either an email or a telephone number.</div>');
                        return;
                    }
                    var formData = $(this).serialize();
                    $.post('<?php echo admin_url('admin-ajax.php'); ?>', formData + '&action=yournotify_subscribe', function(response) {
                        if (response.success) {
                            $('#yournotify-optin-message').html('<div class="alert alert-success">Thank you for subscribing!</div>');
                        } else {
                            $('#yournotify-optin-message').html('<div class="alert alert-danger">' + response.data.message + '</div>');
                        }
                    });
                });
            });
        </script>
        <?php
        return ob_get_clean();
    }

    public function handle_subscription() {
        $name = sanitize_text_field($_POST['yournotify_name']);
        $email = sanitize_email($_POST['yournotify_email']);
        $telephone = sanitize_text_field($_POST['yournotify_telephone']);

        if (empty($email) && empty($telephone)) {
            wp_send_json_error(array('message' => 'Please provide either an email or a telephone number.'));
        }

        $subscription = new Yournotify_Subscription();
        $success = $subscription->add_contact($name, $email, $telephone);

        if ($success) {
            // Save subscription locally
            $subscriptions = get_option('yournotify_subscriptions', array());
            $subscriptions[] = array('name' => $name, 'email' => $email, 'telephone' => $telephone);
            update_option('yournotify_subscriptions', $subscriptions);

            wp_send_json_success(array('message' => 'Thank you for subscribing!'));
        } else {
            wp_send_json_error(array('message' => 'Subscription failed. Please try again.'));
        }
    }
}

new Yournotify_Optin();
?>
<?php
// Ensure AJAX receives list_id from the new setting (removes legacy dropdown dependency)
function yournotify__inject_list_id_for_submit() {
    if (empty($_POST['list_id'])) {
        $lid = get_option('yournotify_list_id', '');
        if ($lid) { $_POST['list_id'] = $lid; }
    }
}
add_action('wp_ajax_yournotify_subscribe_submit', 'yournotify__inject_list_id_for_submit', 1);
add_action('wp_ajax_nopriv_yournotify_subscribe_submit', 'yournotify__inject_list_id_for_submit', 1);
add_action('wp_ajax_yournotify_subscribe', 'yournotify__inject_list_id_for_submit', 1);
add_action('wp_ajax_nopriv_yournotify_subscribe', 'yournotify__inject_list_id_for_submit', 1);
// Also handle legacy action names if they still exist
add_action('wp_ajax_yournotify_optin_submit', 'yournotify__inject_list_id_for_submit', 1);
add_action('wp_ajax_nopriv_yournotify_optin_submit', 'yournotify__inject_list_id_for_submit', 1);

function yournotify__inject_api_key_for_submit() {
    if (empty($_POST['api_key'])) {
        $k = get_option('yournotify_api_key', '');
        if ($k) { $_POST['api_key'] = $k; }
    }
}
add_action('wp_ajax_yournotify_subscribe_submit', 'yournotify__inject_api_key_for_submit', 1);
add_action('wp_ajax_nopriv_yournotify_subscribe_submit', 'yournotify__inject_api_key_for_submit', 1);
add_action('wp_ajax_yournotify_subscribe', 'yournotify__inject_api_key_for_submit', 1);
add_action('wp_ajax_nopriv_yournotify_subscribe', 'yournotify__inject_api_key_for_submit', 1);
add_action('wp_ajax_yournotify_optin_submit', 'yournotify__inject_api_key_for_submit', 1);
add_action('wp_ajax_nopriv_yournotify_optin_submit', 'yournotify__inject_api_key_for_submit', 1);

<?php
/**
 * Email Template: Discussion Like
 *
 * @package ThemeCoursePro
 * @since 1.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$user_name      = $user->display_name ?? '';
$site_url       = home_url();
$liker_name     = $liker_name ?? __( 'Jemand', 'theme-course-pro' );
$content_type   = $content_type ?? 'discussion';
$discussion_url = $discussion_url ?? '';

$content_label = $content_type === 'reply' ? __( 'deine Antwort', 'theme-course-pro' ) : __( 'deine Diskussion', 'theme-course-pro' );
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f5f5f5;">
    <div style="background: linear-gradient(135deg, #ff6b6b 0%, #ee5a5a 100%); padding: 30px; border-radius: 10px 10px 0 0; text-align: center;">
        <h1 style="color: #fff; margin: 0; font-size: 48px;">❤️</h1>
    </div>
    <div style="background: #fff; padding: 30px; border: 1px solid #e0e0e0; border-top: none;">
        <p style="font-size: 16px;">Hallo <?php echo esc_html( $user_name ); ?>,</p>
        
        <p style="font-size: 18px; text-align: center; margin: 20px 0;">
            <strong><?php echo esc_html( $liker_name ); ?></strong><br>
            <span style="color: #666;">hat <?php echo esc_html( $content_label ); ?> geliked!</span>
        </p>
        
        <div style="text-align: center; margin: 30px 0;">
            <a href="<?php echo esc_url( $discussion_url ); ?>" style="display: inline-block; background: linear-gradient(135deg, #ff6b6b 0%, #ee5a5a 100%); color: #fff; padding: 12px 30px; text-decoration: none; border-radius: 6px; font-weight: 600;">
                Beitrag ansehen
            </a>
        </div>
    </div>
    <div style="background: #f5f5f5; padding: 20px; border-radius: 0 0 10px 10px; text-align: center; font-size: 12px; color: #666; border: 1px solid #e0e0e0; border-top: none;">
        <p style="margin: 0 0 10px;">&copy; <?php echo esc_html( date( 'Y' ) ); ?> <?php echo esc_html( $site_name ); ?></p>
        <p style="margin: 0;">
            <a href="<?php echo esc_url( $site_url ); ?>" style="color: #ff6b6b; text-decoration: none;"><?php echo esc_html( $site_url ); ?></a>
        </p>
    </div>
</body>
</html>

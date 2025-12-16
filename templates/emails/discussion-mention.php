<?php
/**
 * Email Template: Discussion Mention
 *
 * @package ThemeCoursePro
 * @since 1.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$user_name        = $user->display_name ?? '';
$site_url         = home_url();
$author_name      = $author_name ?? __( 'Jemand', 'theme-course-pro' );
$discussion_title = $discussion_title ?? '';
$discussion_url   = $discussion_url ?? '';
$content_preview  = $content_preview ?? '';
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f5f5f5;">
    <div style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); padding: 30px; border-radius: 10px 10px 0 0; text-align: center;">
        <h1 style="color: #fff; margin: 0; font-size: 24px;">📣 Du wurdest erwähnt!</h1>
    </div>
    <div style="background: #fff; padding: 30px; border: 1px solid #e0e0e0; border-top: none;">
        <p style="font-size: 16px;">Hallo <?php echo esc_html( $user_name ); ?>,</p>
        
        <p style="font-size: 16px;">
            <strong><?php echo esc_html( $author_name ); ?></strong> hat dich in einer Diskussion erwähnt:
        </p>
        
        <div style="background: #f8f9fa; border-left: 4px solid #f5576c; padding: 15px; margin: 20px 0; border-radius: 0 8px 8px 0;">
            <strong style="color: #333; display: block; margin-bottom: 8px;"><?php echo esc_html( $discussion_title ); ?></strong>
            <?php if ( $content_preview ) : ?>
                <p style="color: #666; margin: 0;">
                    "...<?php echo esc_html( wp_trim_words( $content_preview, 25 ) ); ?>..."
                </p>
            <?php endif; ?>
        </div>
        
        <div style="text-align: center; margin: 30px 0;">
            <a href="<?php echo esc_url( $discussion_url ); ?>" style="display: inline-block; background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: #fff; padding: 12px 30px; text-decoration: none; border-radius: 6px; font-weight: 600;">
                Zur Diskussion
            </a>
        </div>
        
        <p style="font-size: 14px; color: #666;">
            Jemand möchte deine Meinung hören! Klicke auf den Button, um zu antworten.
        </p>
    </div>
    <div style="background: #f5f5f5; padding: 20px; border-radius: 0 0 10px 10px; text-align: center; font-size: 12px; color: #666; border: 1px solid #e0e0e0; border-top: none;">
        <p style="margin: 0 0 10px;">&copy; <?php echo esc_html( date( 'Y' ) ); ?> <?php echo esc_html( $site_name ); ?></p>
        <p style="margin: 0;">
            <a href="<?php echo esc_url( $site_url ); ?>" style="color: #f5576c; text-decoration: none;"><?php echo esc_html( $site_url ); ?></a>
        </p>
    </div>
</body>
</html>

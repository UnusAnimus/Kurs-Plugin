<?php
/**
 * Email Template: Best Answer Marked
 *
 * @package ThemeCoursePro
 * @since 1.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$user_name        = $user->display_name ?? '';
$site_url         = home_url();
$discussion_title = $discussion_title ?? '';
$discussion_url   = $discussion_url ?? '';
$points_earned    = $points_earned ?? 25;
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f5f5f5;">
    <div style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); padding: 30px; border-radius: 10px 10px 0 0; text-align: center;">
        <h1 style="color: #fff; margin: 0; font-size: 24px;">✅ Beste Antwort!</h1>
    </div>
    <div style="background: #fff; padding: 30px; border: 1px solid #e0e0e0; border-top: none;">
        <p style="font-size: 16px;">Hallo <?php echo esc_html( $user_name ); ?>,</p>
        
        <p style="font-size: 16px;">
            <strong>Herzlichen Glückwunsch!</strong> Deine Antwort wurde als <strong style="color: #11998e;">beste Antwort</strong> markiert!
        </p>
        
        <div style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); padding: 20px; margin: 20px 0; border-radius: 10px; text-align: center;">
            <span style="color: #fff; font-size: 14px; text-transform: uppercase; letter-spacing: 1px;">Du hast verdient</span>
            <p style="color: #fff; font-size: 32px; margin: 10px 0 0; font-weight: bold;">
                +<?php echo intval( $points_earned ); ?> Punkte
            </p>
        </div>
        
        <div style="background: #f8f9fa; border-left: 4px solid #11998e; padding: 15px; margin: 20px 0; border-radius: 0 8px 8px 0;">
            <strong style="color: #333;"><?php echo esc_html( $discussion_title ); ?></strong>
        </div>
        
        <div style="text-align: center; margin: 30px 0;">
            <a href="<?php echo esc_url( $discussion_url ); ?>" style="display: inline-block; background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); color: #fff; padding: 12px 30px; text-decoration: none; border-radius: 6px; font-weight: 600;">
                Diskussion ansehen
            </a>
        </div>
        
        <p style="font-size: 14px; color: #666;">
            Deine hilfreichen Antworten werden geschätzt! Mach weiter so und hilf anderen Teilnehmern.
        </p>
    </div>
    <div style="background: #f5f5f5; padding: 20px; border-radius: 0 0 10px 10px; text-align: center; font-size: 12px; color: #666; border: 1px solid #e0e0e0; border-top: none;">
        <p style="margin: 0 0 10px;">&copy; <?php echo esc_html( date( 'Y' ) ); ?> <?php echo esc_html( $site_name ); ?></p>
        <p style="margin: 0;">
            <a href="<?php echo esc_url( $site_url ); ?>" style="color: #11998e; text-decoration: none;"><?php echo esc_html( $site_url ); ?></a>
        </p>
    </div>
</body>
</html>

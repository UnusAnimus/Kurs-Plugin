<?php
/**
 * Course Enrolled Email Template
 *
 * @package ThemeCoursePro
 * @since 1.1.0
 *
 * Available variables:
 * @var WP_User $user        User object.
 * @var string  $course_name Course name.
 * @var string  $course_url  Course URL.
 * @var string  $site_name   Site name.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo esc_html( $course_name ); ?></title>
    <style>
        body {
            margin: 0;
            padding: 0;
            background-color: #f4f4f4;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
        }
        .wrapper {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 40px 30px;
            border-radius: 12px 12px 0 0;
            text-align: center;
        }
        .header h1 {
            color: #ffffff;
            margin: 0;
            font-size: 28px;
            font-weight: 600;
        }
        .content {
            background: #ffffff;
            padding: 40px 30px;
            border-left: 1px solid #e0e0e0;
            border-right: 1px solid #e0e0e0;
        }
        .content h2 {
            color: #333333;
            font-size: 24px;
            margin: 0 0 20px;
        }
        .content p {
            color: #666666;
            font-size: 16px;
            line-height: 1.6;
            margin: 0 0 15px;
        }
        .course-card {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            border-radius: 8px;
            padding: 25px;
            margin: 25px 0;
            text-align: center;
        }
        .course-card h3 {
            color: #333333;
            font-size: 20px;
            margin: 0 0 10px;
        }
        .btn {
            display: inline-block;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #ffffff !important;
            text-decoration: none;
            padding: 15px 40px;
            border-radius: 50px;
            font-size: 16px;
            font-weight: 600;
            margin-top: 15px;
        }
        .btn:hover {
            opacity: 0.9;
        }
        .features {
            margin: 30px 0;
        }
        .feature {
            display: flex;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        .feature-icon {
            width: 24px;
            height: 24px;
            margin-right: 15px;
            flex-shrink: 0;
        }
        .footer {
            background: #f9f9f9;
            padding: 30px;
            border-radius: 0 0 12px 12px;
            text-align: center;
            border: 1px solid #e0e0e0;
            border-top: none;
        }
        .footer p {
            color: #999999;
            font-size: 12px;
            margin: 0 0 10px;
        }
        .footer a {
            color: #667eea;
            text-decoration: none;
        }
        .social-links {
            margin-top: 20px;
        }
        .social-links a {
            display: inline-block;
            margin: 0 8px;
            color: #999999;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="header">
            <h1><?php echo esc_html( $site_name ); ?></h1>
        </div>
        
        <div class="content">
            <h2><?php esc_html_e( 'Willkommen im Kurs!', 'theme-course-pro' ); ?> 🎉</h2>
            
            <p><?php printf(
                /* translators: %s: User name */
                esc_html__( 'Hallo %s,', 'theme-course-pro' ),
                esc_html( $user->display_name )
            ); ?></p>
            
            <p><?php esc_html_e( 'Herzlichen Glückwunsch! Du bist jetzt in folgendem Kurs eingeschrieben:', 'theme-course-pro' ); ?></p>
            
            <div class="course-card">
                <h3><?php echo esc_html( $course_name ); ?></h3>
                <a href="<?php echo esc_url( $course_url ); ?>" class="btn">
                    <?php esc_html_e( 'Kurs starten', 'theme-course-pro' ); ?> →
                </a>
            </div>
            
            <p><?php esc_html_e( 'Was dich erwartet:', 'theme-course-pro' ); ?></p>
            
            <div class="features">
                <div class="feature">
                    <svg class="feature-icon" viewBox="0 0 24 24" fill="none" stroke="#667eea" stroke-width="2">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                    </svg>
                    <span><?php esc_html_e( 'Strukturierte Lektionen und Module', 'theme-course-pro' ); ?></span>
                </div>
                <div class="feature">
                    <svg class="feature-icon" viewBox="0 0 24 24" fill="none" stroke="#667eea" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12,6 12,12 16,14"></polyline>
                    </svg>
                    <span><?php esc_html_e( 'Lerne in deinem eigenen Tempo', 'theme-course-pro' ); ?></span>
                </div>
                <div class="feature">
                    <svg class="feature-icon" viewBox="0 0 24 24" fill="none" stroke="#667eea" stroke-width="2">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22,4 12,14.01 9,11.01"></polyline>
                    </svg>
                    <span><?php esc_html_e( 'Fortschrittsverfolgung und Abzeichen', 'theme-course-pro' ); ?></span>
                </div>
                <div class="feature">
                    <svg class="feature-icon" viewBox="0 0 24 24" fill="none" stroke="#667eea" stroke-width="2">
                        <rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect>
                        <line x1="8" y1="21" x2="16" y2="21"></line>
                        <line x1="12" y1="17" x2="12" y2="21"></line>
                    </svg>
                    <span><?php esc_html_e( 'Video-Lektionen und interaktive Quizze', 'theme-course-pro' ); ?></span>
                </div>
            </div>
            
            <p><?php esc_html_e( 'Wir wünschen dir viel Erfolg beim Lernen!', 'theme-course-pro' ); ?></p>
            
            <p><?php printf(
                /* translators: %s: Site name */
                esc_html__( 'Beste Grüße,<br>Dein %s Team', 'theme-course-pro' ),
                esc_html( $site_name )
            ); ?></p>
        </div>
        
        <div class="footer">
            <p><?php printf(
                /* translators: %s: Year */
                esc_html__( '© %s %s. Alle Rechte vorbehalten.', 'theme-course-pro' ),
                esc_html( date( 'Y' ) ),
                esc_html( $site_name )
            ); ?></p>
            <p>
                <a href="<?php echo esc_url( home_url() ); ?>"><?php echo esc_html( home_url() ); ?></a>
            </p>
            <p style="margin-top: 15px; font-size: 11px;">
                <?php esc_html_e( 'Du erhältst diese E-Mail, weil du dich für einen Kurs angemeldet hast.', 'theme-course-pro' ); ?>
            </p>
        </div>
    </div>
</body>
</html>

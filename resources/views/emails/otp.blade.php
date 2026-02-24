<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ app()->getLocale() === 'ar' ? 'رمز التحقق الخاص بك - كاشتكس' : 'Your OTP Code - Cashtics' }}</title>
</head>
<body style="margin: 0; padding: 0; font-family: {{ app()->getLocale() === 'ar' ? 'Cairo, Segoe UI, Tahoma, Geneva, Verdana, sans-serif' : 'Segoe UI, Tahoma, Geneva, Verdana, sans-serif' }}; background-color: #f8f9fa; line-height: 1.6; direction: {{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }};">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f8f9fa; padding: 20px 0;">
        <tr>
            <td align="center">
                <!-- Main Container -->
                <table width="600" cellpadding="0" cellspacing="0" style="max-width: 600px; background-color: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);">

                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #1A6B3F 0%, #2d7a4f 100%); background-color: #1A6B3F; padding: 30px 20px; text-align: center;">
                            <h1 style="color: #ffffff; font-size: 28px; font-weight: bold; margin: 0; letter-spacing: 1px;">
                                Cash<span style="color: #FFD700;">tics</span>
                            </h1>
                        </td>
                    </tr>

                    <!-- Main Content -->
                    <tr>
                        <td style="padding: 40px 30px; text-align: center;">

                            <!-- Greeting -->
                            <h2 style="color: #212121; font-size: 24px; font-weight: 600; margin: 0 0 20px 0;">
                                {{ app()->getLocale() === 'ar' ? 'مرحباً' : 'Hello' }} {{ $name }}!
                            </h2>

                            <!-- Message -->
                            <p style="color: #666666; font-size: 16px; margin: 0 0 30px 0; line-height: 1.5;">
                                @if(app()->getLocale() === 'ar')
                                    مرحباً بك في كاشتكس! لإكمال تسجيلك والبدء في تحويل أنشطتك على وسائل التواصل الاجتماعي إلى أموال حقيقية، يرجى التحقق من عنوان بريدك الإلكتروني باستخدام رمز التحقق أدناه.
                                @else
                                    Welcome to Cashtics! To complete your registration and start turning your social media actions into real cash, please verify your email address using the OTP code below.
                                @endif
                            </p>

                            <!-- OTP Container -->
                            <table width="100%" cellpadding="0" cellspacing="0" style="margin: 30px 0;">
                                <tr>
                                    <td style="background: linear-gradient(135deg, #E8EDE9 0%, #f0f4f1 100%); background-color: #E8EDE9; border-radius: 12px; padding: 25px; border: 2px solid #1A6B3F;">
                                        <p style="color: #1A6B3F; font-size: 14px; font-weight: 600; margin: 0 0 10px 0; text-transform: uppercase; letter-spacing: 1px;">
                                            {{ app()->getLocale() === 'ar' ? 'رمز التحقق الخاص بك' : 'YOUR VERIFICATION CODE' }}
                                        </p>
                                        <p style="color: #1A6B3F; font-size: 32px; font-weight: bold; letter-spacing: 8px; margin: 0; font-family: 'Courier New', monospace;">
                                            {{ $otp }}
                                        </p>
                                    </td>
                                </tr>
                            </table>

                            <!-- Divider -->
                            <table width="100%" cellpadding="0" cellspacing="0" style="margin: 20px 0;">
                                <tr>
                                    <td style="height: 2px; background: linear-gradient(90deg, transparent 0%, #1A6B3F 50%, transparent 100%); background-color: #1A6B3F;"></td>
                                </tr>
                            </table>

                            <!-- Security Message -->
                            <p style="color: #666666; font-size: 16px; margin: 0; line-height: 1.5;">
                                @if(app()->getLocale() === 'ar')
                                    سينتهي صلاحية هذا الرمز خلال 10 دقائق لأغراض الأمان. إذا لم تطلب هذا الرمز، يرجى تجاهل هذا البريد الإلكتروني.
                                @else
                                    This code will expire in 10 minutes for security purposes. If you didn't request this code, please ignore this email.
                                @endif
                            </p>

                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color: #E8EDE9; padding: 25px 30px; text-align: center;">
                            <p style="color: #666666; font-size: 14px; margin: 0 0 10px 0;">
                                @if(app()->getLocale() === 'ar')
                                    <strong>مستعد للبدء في الكسب؟</strong><br>
                                    أكمل تسجيلك وابدأ رحلتك مع كاشتكس اليوم!
                                @else
                                    <strong>Ready to start earning?</strong><br>
                                    Complete your registration and begin your journey with Cashtics today!
                                @endif
                            </p>
                            <p style="color: #999999; font-size: 12px; margin: 0; font-style: italic;">
                                {{ app()->getLocale() === 'ar' ? 'هذه رسالة آلية. يرجى عدم الرد على هذا البريد الإلكتروني.' : 'This is an automated message. Please do not reply to this email.' }}
                            </p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>

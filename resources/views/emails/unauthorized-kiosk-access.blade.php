@component('emails.layout')
    <div style="background-color: #f9f9f9; padding: 20px; border-left: 4px solid #dc2626; margin-bottom: 20px;">
        <h2 style="margin: 0; color: #dc2626;">⚠️ Security Alert</h2>
        <p style="margin: 5px 0 0 0; color: #666;">Unauthorized kiosk access attempt detected</p>
    </div>

    <div style="margin-bottom: 20px;">
        <h3 style="color: #1f2937; margin-top: 0;">Attempt Details</h3>

        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="padding: 8px; background-color: #f3f4f6; font-weight: bold; width: 150px;">User Name:</td>
                <td style="padding: 8px;">{{ $attemptingUserName }}</td>
            </tr>
            <tr>
                <td style="padding: 8px; background-color: #f3f4f6; font-weight: bold;">User Email:</td>
                <td style="padding: 8px;">{{ $attemptingUserEmail }}</td>
            </tr>
            <tr>
                <td style="padding: 8px; background-color: #f3f4f6; font-weight: bold;">User Role:</td>
                <td style="padding: 8px;">{{ $attemptingUserRole }}</td>
            </tr>
            <tr>
                <td style="padding: 8px; background-color: #f3f4f6; font-weight: bold;">Kiosk Portal:</td>
                <td style="padding: 8px;">{{ $kioskType }} Attendance Kiosk</td>
            </tr>
            <tr>
                <td style="padding: 8px; background-color: #f3f4f6; font-weight: bold;">Timestamp:</td>
                <td style="padding: 8px;">{{ $timestamp }}</td>
            </tr>
            <tr>
                <td style="padding: 8px; background-color: #f3f4f6; font-weight: bold;">IP Address:</td>
                <td style="padding: 8px; font-family: monospace;">{{ $ipAddress }}</td>
            </tr>
        </table>
    </div>

    <div style="background-color: #fef3c7; border: 1px solid #fcd34d; border-radius: 4px; padding: 15px; margin-bottom: 20px;">
        <h4 style="margin-top: 0; color: #92400e;">⚡ What You Should Do:</h4>
        <ul style="margin: 10px 0; padding-left: 20px; color: #78350f;">
            <li>Review if this access attempt is legitimate</li>
            <li>If it's not, consider reviewing your security settings</li>
            <li>Remind students that the kiosk is admin/officer only</li>
            <li>Check your security logs for patterns</li>
        </ul>
    </div>

    <div style="border-top: 1px solid #e5e7eb; padding-top: 15px; font-size: 12px; color: #666;">
        <p style="margin: 0 0 10px 0;"><strong>Technical Information:</strong></p>
        <p style="margin: 5px 0; font-family: monospace; word-break: break-all;">
            User Agent: {{ $userAgent }}
        </p>
    </div>

    <div style="background-color: #dbeafe; border: 1px solid #93c5fd; border-radius: 4px; padding: 12px; margin-top: 20px; font-size: 13px; color: #1e40af;">
        <strong>Note:</strong> This is an automated security notification. Only admins and SSG officers are authorized to access the attendance kiosk.
    </div>
@endcomponent

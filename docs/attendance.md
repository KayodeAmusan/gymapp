# Auracle · Reception guide

The portal supports staff check-in by search and camera. Both use the same online database. No RFID hardware or electronic lock is involved.

## At reception

1. Sign in as a receptionist, gym administrator or super administrator. Choose Attendance.
2. For manual check-in, enter at least two characters of the name or membership ID, or the full phone number. Confirm the person's identity against the result and choose **Check in**. Refine the query if several members match.
3. For a QR check-in, the member signs in and chooses **Show QR code** under My membership or Attendance. Reception chooses **Scan QR code**, allows camera access and centres the pass. The scanner stops after one reading. Camera frames are decoded on the device.
4. Admit on a new **Checked in** result. A duplicate, a retrieved prior result or an unavailable connection does not authorise another visit. If the network drops, keep the screen open and retry the original request. Check history before starting over.
5. Check today's counts and filter by date or outcome in Attendance. Times use the branch timezone. Members see only their own linked visits. Invalid or expired QR attempts are recorded without identifying a member.

## Rules and recovery

A QR pass contains a random token, is valid for up to 60 seconds and is consumed on its first recognised attempt. Generating a replacement invalidates the old pass. Hiding the image does not revoke it. A copied code could be used first, so staff should compare the returned name and member ID to the person at the desk.

The API checks the branch, membership, start and end dates, confirmed payment or administrator waiver, suspension and remaining allowance. A successful check-in consumes one visit for capped plans. Unlimited plans track use without a cap. Within 10 seconds of admission, another attempt at that branch is declined even if a different method is used. Set CHECKIN_DUPLICATE_SECONDS to change this interval. Replaying the same request ID never charges twice.

Camera access requires HTTPS or localhost. Use manual entry if the camera is unavailable. Both methods require a connection to the portal. This release has no offline admission mode.

## Upgrading an existing portal

Back up the database and private files. Keep the existing APP_KEY because the migration uses it to read encrypted phone numbers and build a keyed search index. Confirm the branch timezone and currency. For NGN installations, local 11-digit numbers starting with 0 also match the corresponding +234 number.

Deploy the new PHP and built frontend together, including the separate QR scanner JavaScript chunk. Run php artisan migrate --force on staging and refresh configuration caches. Test a paid visit pack, an exhausted pack, a timed plan, an expired QR and simultaneous submissions. Check camera permissions on the actual reception device before release. Preserve attendance records when rolling back application code.

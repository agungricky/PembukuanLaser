$url = "https://webhookdev.dahakreasidigital.my.id/api/webhooks/mengantar"

$secureSecret = Read-Host "Masukkan Webhook Secret Sandbox" -AsSecureString
$secret = [System.Net.NetworkCredential]::new("", $secureSecret).Password

$timestamp = [DateTimeOffset]::UtcNow.ToUnixTimeMilliseconds().ToString()

$body = '{"cnote_no":"JNE1234567890","order_id":"ORD-000123","courier":"JNE","service_code":"REG","status_category":"DELIVERED"}'

$encoding = [System.Text.Encoding]::UTF8

$hmac = [System.Security.Cryptography.HMACSHA256]::new($encoding.GetBytes($secret))

$hash = $hmac.ComputeHash($encoding.GetBytes("$timestamp.$body"))

$signature = [BitConverter]::ToString($hash).Replace("-", "").ToLower()

$hmac.Dispose()
Remove-Variable secret, secureSecret

$headers = @{
    "x-timestamp" = $timestamp
    "x-signature" = $signature
    "x-environment" = "sandbox"
}

Write-Host "Timestamp: $timestamp"
Write-Host "Signature Length: $($signature.Length)"

try {
    $response = Invoke-WebRequest `
        -Uri $url `
        -Method Post `
        -Headers $headers `
        -ContentType "application/json" `
        -Body ($encoding.GetBytes($body)) `
        -UseBasicParsing

    Write-Host "HTTP Status: $($response.StatusCode)"
    Write-Host $response.Content
}
catch {
    Write-Host $_.Exception.Message
    Write-Host $_.ErrorDetails.Message
}
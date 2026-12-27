{{-- 인증 코드 메일 본문. $prefix 는 문구 키 묶음 (예: builder.mail.registration_code). 코드는 고정폭 글꼴로 보여요. --}}
<p style="margin:0 0 8px;font-size:18px;font-weight:700;">{{ __($prefix.'.title') }}</p>
<p style="margin:0 0 24px;font-size:14px;color:#697386;">{{ __($prefix.'.intro') }}</p>
<p style="margin:0 0 24px;padding:16px;background:#f5f6fa;border-radius:8px;text-align:center;font-family:Menlo,Consolas,'Courier New',monospace;font-size:28px;font-weight:700;letter-spacing:6px;">{{ $code }}</p>
<p style="margin:0 0 4px;font-size:13px;color:#697386;">{{ __($prefix.'.expires', ['minutes' => $minutes]) }}</p>
<p style="margin:0;font-size:13px;color:#697386;">{{ __($prefix.'.ignore') }}</p>

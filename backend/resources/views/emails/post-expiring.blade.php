<p>Hello,</p>

<p>Your UniMates post "{{ $title }}" will be deleted automatically on {{ $expiresAt->format('j M Y, H:i') }} (UTC).</p>

<p>UniMates removes posts automatically after {{ config('unimates.post_lifetime_months') }} months to keep the information up to date. You can delete the post yourself at any time, or publish a new one if you still need it.</p>

<p><a href="{{ $link }}">Open the post</a></p>
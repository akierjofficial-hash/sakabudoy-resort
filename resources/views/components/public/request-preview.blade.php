<aside class="card booking-panel request-preview" aria-labelledby="request-preview-heading" x-show="space || start || end" x-cloak>
    <h3 id="request-preview-heading">Request summary</h3>
    <dl class="booking-summary">
        <dt>Space</dt><dd x-text="space || 'Choose a space'"></dd>
        <dt>Start (Philippine time)</dt><dd x-text="formatTime(start)"></dd>
        <dt>End (Philippine time)</dt><dd x-text="formatTime(end)"></dd>
    </dl>
    <p>The resort will review your request before confirming availability.</p>
</aside>

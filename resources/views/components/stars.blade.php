@props(['rating'])
<span class="stars" aria-label="{{ $rating }} out of 5 stars"><span aria-hidden="true">{{ str_repeat('★',(int)$rating) }}<span class="empty-stars">{{ str_repeat('★',5-(int)$rating) }}</span></span></span>

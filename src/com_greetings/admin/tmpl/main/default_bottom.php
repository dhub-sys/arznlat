<?php
\defined('_JEXEC') or die;

/** Closing of every screen: the actions of the page go up to the toolbar, as in the Dashboard. */
?>
<script>(function(){var t=document.getElementById('sp-n-toolbar'),a=document.querySelector('.sp-workspace > .sp-standalone-actions');if(t&&a){a.classList.add('is-in-toolbar');t.appendChild(a);}
document.addEventListener('click',function(ev){document.querySelectorAll('details.sp-n-switch[open]').forEach(function(d){if(!d.contains(ev.target))d.open=false;});});
document.addEventListener('keydown',function(ev){if(ev.key==='Escape')document.querySelectorAll('details.sp-n-switch[open]').forEach(function(d){d.open=false;});});})();</script>
</section>
</div>

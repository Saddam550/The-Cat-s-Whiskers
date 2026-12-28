<?php
require_once dirname(__DIR__).'/config/bootstrap.php';
function public_header(string $title, string $active, string $eyebrow, string $heading, string $intro): void {
    $nav = ['index.html'=>'Home','about.html'=>'Our Story','menu.php'=>'Menu','gallery.html'=>'Gallery','reservations.php'=>'Reservations','order.php'=>'Order Online','contact.php'=>'Contact','faq.html'=>'FAQ'];
    ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e($title)?> | The Cat’s Whiskers</title><link rel="stylesheet" href="assets/style.css"><link rel="stylesheet" href="assets/advanced.css"></head><body>
<div class="topbar">DINNER, LITTLE PLATES &amp; LASTING MOMENTS · DAILY 5–9 PM · <a href="tel:+14154156456">415-415-6456</a></div>
<header class="site-header"><div class="container nav-wrap"><a class="brand" href="index.html"><span class="brand-mark">猫</span><span class="brand-name">The Cat’s Whiskers<span class="brand-sub">San Francisco · Outer Richmond</span></span></a><button class="menu-toggle" aria-label="Toggle navigation" aria-expanded="false">☰</button><nav class="nav-links"><?php foreach($nav as $href=>$label):?><a class="<?=$href===$active?'active':''?>" href="<?=$href?>"><?=$label?></a><?php endforeach;?></nav><a class="nav-cta" href="order.php">Order online</a></div></header>
<main><section class="page-hero"><div class="container"><span class="eyebrow"><?=e($eyebrow)?></span><h1><?=e($heading)?></h1><p><?=e($intro)?></p></div></section>
<?php }
function public_footer(): void { ?></main>
<footer class="site-footer"><div class="container"><div class="footer-grid"><div><div class="footer-brand">The Cat’s Whiskers</div><p>New American cooking, thoughtful little plates, and memorable evenings in San Francisco’s Outer Richmond.</p></div><div><h4>Explore</h4><div class="footer-links"><a href="menu.php">Food &amp; drink</a><a href="reviews.php">Reviews</a><a href="track.php">Track order</a></div></div><div><h4>Visit</h4><div class="footer-links"><a href="contact.php">3532 Balboa Street</a><a href="tel:+14154156456">415-415-6456</a></div></div><div><h4>Hours</h4><div class="footer-links"><span>Daily · 5–9 PM</span></div></div></div><div class="footer-bottom"><span>© <span data-year></span> The Cat’s Whiskers</span><a href="privacy.html">Privacy policy</a></div></div></footer>
<script src="assets/script.js"></script></body></html><?php }
/** Simple spam guard for public forms: hidden trap field plus one submission per 30 seconds. */
function form_guard(string $key): void {
    csrf_check();
    if (!empty($_POST['website'])) throw new RuntimeException('Your message could not be sent.');
    if (time() - (int)($_SESSION['_last_'.$key] ?? 0) < 30) throw new RuntimeException('Please wait a few seconds before sending again.');
}

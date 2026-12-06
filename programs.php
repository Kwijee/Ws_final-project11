<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Programs';
require __DIR__ . '/includes/header.php';
?>
<section class="site-page">
 <header class="site-page-hero programs-page-hero">
  <span class="eyebrow">LEARN · IMPROVE · PLAY</span>
  <h1>Programs for every <em>player.</em></h1>
  <p>Build confidence, sharpen your skills, and enjoy more pickleball with the PaddlePlay community.</p>
 </header>
 <div class="program-card-grid">
  <article class="program-card">
   <div class="program-card-image program-image-beginner"><img src="assets/img/court-01.jpg" alt="Pickleball court ready for a beginner lesson" loading="lazy"><span aria-hidden="true">01</span></div>
   <div class="program-card-content"><span class="program-label">START HERE</span><h2>Beginner Program</h2><p>Learn the rules, basic shots, and court positioning in a welcoming setting.</p><a class="text-link" href="open_play.php">Find a session <span>↗</span></a></div>
  </article>
  <article class="program-card">
   <div class="program-card-image program-image-skills"><img src="assets/img/court-01.jpg" alt="Pickleball court for skill development practice" loading="lazy"><span aria-hidden="true">02</span></div>
   <div class="program-card-content"><span class="program-label">LEVEL UP</span><h2>Skill Development</h2><p>Practice footwork, shot selection, and match strategy at your own pace.</p><a class="text-link" href="book.php">Book practice time <span>↗</span></a></div>
  </article>
  <article class="program-card">
   <div class="program-card-image program-image-clinic"><img src="assets/img/court-01.jpg" alt="Pickleball court for a group clinic" loading="lazy"><span aria-hidden="true">03</span></div>
   <div class="program-card-content"><span class="program-label">PLAY TOGETHER</span><h2>Group Clinics</h2><p>Get more games in, meet local players, and learn together on court.</p><a class="text-link" href="open_play.php">Explore open play <span>↗</span></a></div>
  </article>
 </div>
 <aside class="site-callout"><div><span class="eyebrow">READY WHEN YOU ARE</span><h2>Your next game starts here.</h2></div><a class="btn btn-lime" href="book.php">Book a court <span>↗</span></a></aside>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

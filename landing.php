<?php
require_once 'includes/bootstrap.php';
$pageTitle = 'Home';
$bookTarget = app_access() ? 'book.php' : 'guest_start.php?next=book.php';
$eventsTarget = app_access() ? 'tournaments.php' : 'guest_start.php?next=tournaments.php';
$openPlayTarget = app_access() ? 'open_play.php' : 'guest_start.php?next=open_play.php';
$featuredEvent = $pdo->query("SELECT tournament_id,name,tournament_date,start_time,venue FROM tournaments WHERE tournament_date>=CURDATE() ORDER BY tournament_date,start_time LIMIT 1")->fetch();
require 'includes/header.php';
?>
<section class="hero home-hero" aria-labelledby="hero-title">
 <div class="hero-copy">
  <h1 id="hero-title">Paddle<em>Play</em></h1>
  <h2>Book. Play. Repeat.</h2>
  <p>Your go-to platform for pickleball court reservations.</p>
  <div class="hero-actions">
   <a class="btn btn-lime" href="<?= e($bookTarget) ?>">Reserve a Court <span aria-hidden="true">→</span></a>
  </div>
 </div>
 <div class="hero-visual" aria-hidden="true">
  <span class="visual-glow"></span>
  <span class="visual-paddle"><i></i></span>
  <span class="visual-ball"><i></i></span>
 </div>
</section>
<section class="section home-how" id="how">
 <div class="section-heading">
  <div>
   <span class="eyebrow">YOUR NEXT GAME STARTS HERE</span>
   <h2>Make court time <em>easy.</em></h2>
  </div>
  <p>Find an open court, choose a time, and get ready to play.</p>
 </div>
 <div class="steps">
  <article>
   <span class="step-no">01 / BOOK</span>
   <div class="step-icon" aria-hidden="true">▦</div>
   <h3>Book a Court</h3>
   <p>Find an available court and reserve a time that works for you.</p>
   <a class="text-link" href="<?= e($bookTarget) ?>">Find a court <span>↗</span></a>
  </article>
  <article>
   <span class="step-no">02 / CONNECT</span>
   <div class="step-icon" aria-hidden="true">♧</div>
   <h3>Join Programs</h3>
   <p>Meet other players and find a welcoming game at your level.</p>
   <a class="text-link" href="programs.php">Explore programs <span>↗</span></a>
  </article>
  <article>
   <span class="step-no">03 / COMPETE</span>
   <div class="step-icon" aria-hidden="true">♜</div>
   <h3>Play in Events</h3>
   <p>Join community sessions and friendly tournaments.</p>
   <a class="text-link" href="<?= e($eventsTarget) ?>">See events <span>↗</span></a>
  </article>
 </div>
</section>
<section class="home-features" aria-label="PaddlePlay features">
 <a href="<?= e($bookTarget) ?>"><span aria-hidden="true">▦</span><strong>Book a Court</strong><small>Reserve your game time easily.</small></a>
 <a href="programs.php"><span aria-hidden="true">♧</span><strong>Join Programs</strong><small>Sessions to practice and meet other players.</small></a>
 <a href="<?= e($eventsTarget) ?>"><span aria-hidden="true">♜</span><strong>Tournaments</strong><small>Friendly matches and competitive play.</small></a>
 <a href="<?= e($openPlayTarget) ?>"><span aria-hidden="true">♧</span><strong>Community</strong><small>Meet, play, and connect with others.</small></a>
</section>
<section class="home-event-section" aria-labelledby="upcoming-title">
 <div class="home-event-card">
  <div class="home-event-copy">
   <span class="eyebrow">UPCOMING EVENT</span>
   <?php if ($featuredEvent): ?>
    <h2 id="upcoming-title"><?= e($featuredEvent['name']) ?></h2>
    <p><?= e(date('D, M j, Y', strtotime($featuredEvent['tournament_date']))) ?> · <?= e($featuredEvent['venue']) ?></p>
    <a class="text-link" href="<?= e($eventsTarget) ?>">View event <span>↗</span></a>
   <?php else: ?>
    <h2 id="upcoming-title">Your next game starts here.</h2>
    <p>Check back soon for upcoming community events.</p>
    <a class="text-link" href="<?= e($eventsTarget) ?>">Explore events <span>↗</span></a>
   <?php endif; ?>
  </div>
  <img src="assets/img/court-01.jpg" alt="Pickleball court ready for the next event" loading="lazy">
 </div>
</section>
<?php require 'includes/footer.php'; ?>

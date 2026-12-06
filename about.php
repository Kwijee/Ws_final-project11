<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'About PaddlePlay';
$courtCount = (int)$pdo->query("SELECT COUNT(*) FROM courts WHERE status='available'")->fetchColumn();
$upcomingTournaments = (int)$pdo->query('SELECT COUNT(*) FROM tournaments WHERE tournament_date>=CURDATE()')->fetchColumn();
$upcomingSessions = (int)$pdo->query("SELECT COUNT(*) FROM open_play_sessions WHERE session_date>=CURDATE() AND status='open'")->fetchColumn();
require __DIR__ . '/includes/header.php';
?>
<section class="site-page about-page">
 <header class="site-page-hero about-page-hero">
  <span class="eyebrow">PLAY · LEARN · COMPETE · CONNECT</span>
  <h1>More than a court.<br><em>A community.</em></h1>
  <p>PaddlePlay makes it easier to find your game, meet your people, and keep coming back for more.</p>
 </header>
 <section class="about-story">
  <div class="about-photo"><img src="assets/img/court-01.jpg" alt="Pickleball court at PaddlePlay" loading="lazy"><span>PADDLEPLAY COURTS</span></div>
  <div class="about-copy">
   <span class="eyebrow">OUR STORY</span>
   <h2>A place for every kind of player.</h2>
   <p>Whether you are picking up a paddle for the first time or looking for your next competitive match, PaddlePlay brings court reservations and community play together in one place.</p>
   <div class="about-values">
    <article><span aria-hidden="true">✦</span><div><h3>Our mission</h3><p>Make pickleball welcoming, accessible, and easy to play.</p></div></article>
    <article><span aria-hidden="true">◎</span><div><h3>Our vision</h3><p>Help every player find a court, a team, and a reason to return.</p></div></article>
   </div>
  </div>
 </section>
 <div class="about-stats" aria-label="PaddlePlay at a glance">
  <div><strong><?= $courtCount ?></strong><span>AVAILABLE COURTS</span></div>
  <div><strong><?= $upcomingTournaments ?></strong><span>UPCOMING TOURNAMENTS</span></div>
  <div><strong><?= $upcomingSessions ?></strong><span>OPEN PLAY SESSIONS</span></div>
  <div><strong>All</strong><span>SKILL LEVELS</span></div>
 </div>
 <aside class="site-callout"><div><span class="eyebrow">COME PLAY WITH US</span><h2>Find your next court.</h2></div><a class="btn btn-lime" href="book.php">Book a court <span>↗</span></a></aside>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

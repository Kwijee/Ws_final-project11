<?php
require_once 'includes/bootstrap.php';
if (logged_in()) {
    $welcomeScreen = true;
    $pageTitle = 'Welcome back';
    require 'includes/header.php';
    ?>
    <section class="welcome-screen" id="welcome-screen" data-redirect-delay="6000">
        <div class="welcome-orbit welcome-orbit-one"></div><div class="welcome-orbit welcome-orbit-two"></div>
        <div class="welcome-court"><span></span><i></i></div>
        <div class="welcome-paddle"></div><div class="welcome-ball"></div>
        <div class="welcome-content">
            <a class="brand welcome-brand" href="dashboard.php"><span class="brand-mark">P</span><span>Paddle</span><strong>Play</strong></a>
            <span class="welcome-eyebrow"><i></i> YOUR COURT IS WAITING</span>
            <h1>Welcome back,<br><em><?= e($_SESSION['full_name'] ?? 'Player') ?>.</em></h1>
            <p>Your next great game starts here.</p>
            <div class="welcome-progress"><span></span></div>
            <div class="welcome-footer"><span>Getting your dashboard ready</span><a href="dashboard.php">Go now <b>↗</b></a></div>
        </div>
        <div class="welcome-mark">PP<span>·</span></div>
    </section>
    <?php
    require 'includes/footer.php';
    exit;
}
$pageTitle='Find your court';
require 'includes/header.php';
?>
<section class="hero">
 <div class="hero-copy"><span class="eyebrow"><i></i> YOUR GAME STARTS HERE</span>
 <h1>Make time<br>for <em>your game.</em></h1>
 <p>Book a pickleball court in just a few clicks. Less planning, more playing.</p>
 <div class="hero-actions"><a class="btn btn-lime" href="<?= logged_in() ? 'book.php' : 'register.php' ?>">Book a court <span>↗</span></a><a class="text-link" href="#how">How it works <span>↓</span></a></div>
 <div class="hero-proof"><div class="avatar-stack"><b>J</b><b>M</b><b>A</b></div><span><strong>Ready when you are.</strong><br>Pick a time and get on court.</span></div></div>
 <div class="hero-visual" aria-label="Illustration of a pickleball court, paddle, and ball" role="img">
  <div class="visual-glow"></div><div class="visual-court"><span></span></div><div class="visual-net"></div>
  <div class="visual-paddle"><i></i></div><div class="visual-ball"><i></i></div>
  <div class="photo-tag"><span class="live-dot"></span> COURTS ARE WAITING</div>
  <div class="photo-caption"><strong>Play more. Wait less.</strong><span>Your next match is one booking away.</span></div>
  <div class="visual-booking"><span class="booking-check">✓</span><span><strong>Your next game</strong><small>One good decision away</small></span><b>↗</b></div>
 </div>
 <div class="hero-stamp"><strong>01</strong><span>FIND YOUR<br>COURT</span></div>
</section>
<section class="feature-strip"><div><strong>01</strong><span>Choose a court</span></div><div><strong>02</strong><span>Pick your time</span></div><div><strong>03</strong><span>Show up & play</span></div></section>
<section class="section" id="how"><div class="section-heading"><div><span class="eyebrow">SIMPLE BY DESIGN</span><h2>Good games start<br>with a <em>good plan.</em></h2></div><p>Everything you need to reserve your spot, all in one place.</p></div>
<div class="steps"><article><span class="step-no">01 / DISCOVER</span><div class="step-icon">⌖</div><h3>Find your court</h3><p>Explore available courts and choose the one that works for your game.</p></article><article><span class="step-no">02 / RESERVE</span><div class="step-icon">◷</div><h3>Lock in a time</h3><p>Select your date and playing hours. Your reservation details stay in one place.</p></article><article><span class="step-no">03 / PLAY</span><div class="step-icon">↗</div><h3>Get out and play</h3><p>Check your upcoming bookings and arrive ready for your next match.</p></article></div></section>
<section class="cta-band"><div><span class="eyebrow">READY TO GET STARTED?</span><h2>Your court is calling.</h2></div><a class="btn btn-lime" href="<?= logged_in() ? 'book.php' : 'register.php' ?>">Reserve your court ↗</a></section>
<?php require 'includes/footer.php'; ?>

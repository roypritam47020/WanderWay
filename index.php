<?php require_once __DIR__ . '/../config/app.php';
$destinations = $db->query("SELECT id,name,country,city,description FROM destinations WHERE status='active' ORDER BY id DESC LIMIT 6")->fetchAll();
$packages = $db->query("SELECT p.id,p.title,p.price,p.duration,d.name AS destination FROM packages p LEFT JOIN destinations d ON d.id=p.destination_id WHERE p.status='active' ORDER BY p.id DESC LIMIT 6")->fetchAll();
include __DIR__ . '/../app/header.php'; ?>
<section class="hero"><div><span class="eyebrow">EXPLORE THE WORLD WITH US</span><h1>Your next journey<br><em>starts here.</em></h1><p>Discover destinations, explore tour packages and plan memorable trips with WanderWay.</p><a class="btn" href="<?= BASE_URL ?>/packages.php">Explore Packages</a></div></section>
<main class="container">
  <div class="section-head"><div><span class="eyebrow">EXPLORE</span><h2>Popular Destinations</h2></div><a href="<?= BASE_URL ?>/destinations.php">View all →</a></div>
  <div class="grid"><?php foreach($destinations as $d): ?><article class="card"><div class="card-art">✦</div><div class="card-body"><h3><?=e($d['name'])?></h3><p><?=e(trim(($d['city']??'').' '.($d['country']??'')))?></p><p><?=e(mb_strimwidth($d['description']??'',0,100,'…'))?></p></div></article><?php endforeach; ?><?php if(!$destinations): ?><p>No destinations published yet.</p><?php endif; ?></div>
  <div class="section-head"><div><span class="eyebrow">TRAVEL DEALS</span><h2>Featured Packages</h2></div><a href="<?= BASE_URL ?>/packages.php">View all →</a></div>
  <div class="grid"><?php foreach($packages as $p): ?><article class="card"><div class="card-art">✈</div><div class="card-body"><h3><?=e($p['title'])?></h3><p><?=e($p['destination']??'Destination')?></p><p><?=e($p['duration'])?> · ৳<?=number_format((float)$p['price'],2)?></p><a class="btn btn-small" href="<?=BASE_URL?>/booking.php?package_id=<?=(int)$p['id']?>">Book Now</a></div></article><?php endforeach; ?><?php if(!$packages): ?><p>No packages published yet.</p><?php endif; ?></div>
</main>
<?php include __DIR__ . '/../app/footer.php'; ?>

<!DOCTYPE html>
<html lang="de">
    <?php require __DIR__ . "/headers.php";?>
<body>

    <link rel="preload" fetchpriority="high" as="image" href="/resources/forest01.jpg" type="image/jpeg">

    <section id="bg" class="blur" style="background-image: url('/resources/forest01.jpg');"></section>
    <section id="blur" class="blur"></section>

    <?php require __DIR__ . "/topBar.php";?>
    
    <main role="main">
        <?= $content?>
    </main>

    <?php require __DIR__ . "/footer.php";?>
</body>
</html>
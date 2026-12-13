<header role="banner">
    <div class="logo">
        <a href="/" class="image"><img
            src="/resources/logoInv.svg"
            alt="CanTaB Logo"
        ></a>
    </div>
    <div class="right">
        <a class="loginIcon" href="<?= !empty($_SESSION['oidc_authenticated']) ? '/dashboard.php' : '/oidc/login' ?>"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-user preview-icon"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></a>
        <svg class="menuIcon" xmlns="http://www.w3.org/2000/svg" width="50" height="50" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-menu-icon lucide-menu"><path d="M4 5h16"/><path d="M4 12h16"/><path d="M4 19h16"/></svg>
        <svg class="menuIcon null" xmlns="http://www.w3.org/2000/svg" width="60" height="60" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-x-icon lucide-x"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
    </div>
</header>
<section class="abstand"></section>

<nav role="navigation">
    <div class="menu container">
        <a href="/">START</a>
        <a href="/#info">DIE SHOW</a>
        <a href="/#lineup">LINEUP</a>
        <a href="/tickets">TICKETS KAUFEN</a>
        <a href="/anreise">ANREISE</a>
    </div>
    <div class="rechtlich container">
            <a href="/impressum">IMPRESSUM</a>
            <a href="/agb">AGB</a>
            <a href="/datenschutz">DATENSCHUTZ</a>
    </div>
</nav>

<script>
    var menuActive = false;
    $(".menuIcon").off().click(()=>{toggleMenu();});
    $('nav').off().click(()=>{toggleMenu();});

    function toggleMenu() {
        menuActive = !menuActive;
        $(".menuIcon").each(function() {
            if ($(this).hasClass("null"))
                $(this).removeClass("null");
            else $(this).addClass("null");
        });
        if (menuActive) $("nav").addClass("open");
        else $("nav").removeClass("open");
        if (menuActive) document.getElementById("headerLogo").style.opacity = 1;
        else updateLogoVisibility();
    }
</script>
<header role="banner">
    <div class="logo">
        <a href="/" class="image"><img
            src="/resources/logoInv.svg"
            alt="CanTaB Logo"
        ></a>
    </div>
    <div class="right">
        <?php if (Controller::isLoggedIn()): ?>
            <a class="loginIcon" href="https://login.cantab-corp.de/if/user/settings" target="_blank" rel="noopener noreferrer"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-user-cog preview-icon"><path d="M10 15H6a4 4 0 0 0-4 4v2"/><path d="m14.305 16.53.923-.382"/><path d="m15.228 13.852-.923-.383"/><path d="m16.852 12.228-.383-.923"/><path d="m16.852 17.772-.383.924"/><path d="m19.148 12.228.383-.923"/><path d="m19.53 18.696-.382-.924"/><path d="m20.772 13.852.924-.383"/><path d="m20.772 16.148.924.383"/><circle cx="18" cy="15" r="3"/><circle cx="9" cy="7" r="4"/></svg></a>
            <form method="post" action="/oidc/logout">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit" style="background: none; border: none; padding: 0; margin: 0; display: flex; align-items: center; justify-content: center; cursor: pointer;">
            <div class="loginIcon"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-log-out preview-icon"><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/></svg></div></button>
        </form>
        <?php else: ?>
            <a class="loginIcon" href="/oidc/login"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-user preview-icon"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></a>
        <?php endif; ?>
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
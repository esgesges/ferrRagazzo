<?php
require __DIR__ . '/db.php';
$pageTitle = 'Informazioni';
require __DIR__ . '/header.php';
?>
<main class="container">
    <div class="info-hero">
        <h1>Informazioni su di noi</h1>
        <p>Il 1° settembre 2020 abbiamo raggiunto un sorprendente obiettivo… <strong>50 anni di attività</strong>. Siamo presenti sul nostro territorio dal 1970, con il tempo abbiamo ampliato sempre di più la gamma di prodotti, con la necessità, quindi, di cercare strutture sempre più grandi, ma rimanendo sempre a Palazzolo.</p>
        <p>Oltre alla vendita di prodotti di Ferramenta, Colori e Casalinghi, con gli anni ci siamo specializzati nella vendita ed installazione di <strong>zanzariere</strong> di vario tipo per ogni esigenza.</p>
        <p>Nella nostra gamma di prodotti, puoi trovare: Scale, Cilindri, Serrature, Accessori per giardinaggio, Raccordi, Cassette posta, Utensili manuali ed elettrici, Materiale elettrico (spine, prese, ciabatte, prolunghe...), Tovagliato cerato, Detergenti per la casa sia professionali che biologici (in bottiglia o sfusi), Bottiglie scure per olio o trasparenti in varie misure, Lattine per olio 2lt – 3lt – 5lt, Fusti olio da 10lt fino a 50lt e tanto altro...</p>

        <div class="contact-info">
            <div class="info-item"><i class="fa-solid fa-location-dot"></i><p>Via Prele 11, 37060 Sona</p></div>
            <div class="info-item"><i class="fa-solid fa-phone"></i><p><a href="tel:+390456080042">045 6080042</a></p></div>
            <div class="info-item"><i class="fa-solid fa-envelope"></i><p><a href="mailto:info@ferramentaragazzo.it">info@ferramentaragazzo.it</a></p></div>
            <div class="info-item"><i class="fa-solid fa-clock"></i><p>Lun–Ven: 8:30–12:30, 15:00–19:00</p></div>
        </div>

        <div class="map-section">
            <h2><i class="fa-solid fa-map-location-dot"></i> Dove siamo</h2>
            <iframe class="map-frame"
                    src="https://maps.google.com/maps?q=Ferramenta%20Ragazzo%2C%20Via%20Prele%2011%2C%2037060%20Sona&z=15&output=embed"
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"
                    title="Mappa di Ferramenta Ragazzo — Via Prele 11, Sona"
                    allowfullscreen></iframe>
            <div class="map-actions">
                <a class="btn" target="_blank" rel="noopener"
                   href="https://www.google.com/maps/search/?api=1&query=Ferramenta%20Ragazzo%2C%20Via%20Prele%2011%2C%2037060%20Sona">
                    <i class="fa-solid fa-diamond-turn-right"></i> Apri in Google Maps
                </a>
            </div>
        </div>

        <div class="request-cta">
            <h2>Non trovi quello che cerchi?</h2>
            <p>Usa il form <strong>Chiedicelo</strong>: scrivici il prodotto che non troviamo a catalogo e, se possibile, lo ordiniamo per te.</p>
            <a class="btn" href="chiedicelo.php"><i class="fa-solid fa-lightbulb"></i> Vai al form Chiedicelo</a>
        </div>

        <div class="features-section">
            <h2>I nostri servizi</h2>
            <ul class="features-list">
                <li><i class="fa-solid fa-tools"></i> Vendita prodotti di ferramenta</li>
                <li><i class="fa-solid fa-paint-roller"></i> Vendita colori e vernici</li>
                <li><i class="fa-solid fa-home"></i> Vendita articoli per la casa</li>
                <li><i class="fa-solid fa-bug"></i> Installazione zanzariere</li>
                <li><i class="fa-solid fa-key"></i> Duplicazione chiavi</li>
                <li><i class="fa-solid fa-truck-loading"></i> Consegna a domicilio</li>
            </ul>
        </div>

        <div class="newsletter-section">
            <h2>Iscriviti alla newsletter</h2>
            <form class="newsletter-form" id="newsletterForm" novalidate>
                <div class="input-icon-wrapper">
                    <i class="far fa-envelope"></i>
                    <input type="email" id="newsletterEmail" placeholder="La tua email" required aria-label="La tua email">
                </div>
                <button type="submit" class="btn"><i class="fa-solid fa-paper-plane"></i> Iscriviti</button>
            </form>
            <p id="newsletterMsg" class="newsletter-msg" role="status" aria-live="polite"></p>
        </div>
    </div>
</main>
<?php require __DIR__ . '/footer.php'; ?>
<script>
    document.getElementById('newsletterForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const input = document.getElementById('newsletterEmail');
        const msg = document.getElementById('newsletterMsg');
        const val = input.value.trim();
        if (!val || !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(val)) {
            msg.textContent = 'Inserisci un indirizzo email valido.';
            msg.style.color = '#c0392b';
            input.focus();
            return;
        }
        msg.textContent = "Grazie! La newsletter non è ancora attiva — scrivici a info@ferramentaragazzo.it per iscriverti.";
        msg.style.color = '#1e7e34';
        input.value = '';
    });
</script>

$(document).ready(function () {
    // Animación suave de entrada para los elementos de la interfaz de bienvenida
    $('.welcome-card').css({
        'opacity': '0',
        'transform': 'translateY(20px)',
        'transition': 'all 0.6s cubic-bezier(0.16, 1, 0.3, 1)'
    });

    $('.info-badge-card').css({
        'opacity': '0',
        'transform': 'translateY(15px)',
        'transition': 'all 0.5s cubic-bezier(0.16, 1, 0.3, 1)'
    });

    setTimeout(function() {
        $('.welcome-card').css({
            'opacity': '1',
            'transform': 'translateY(0)'
        });
    }, 150);

    // Animación escalonada para las tarjetas de información
    $('.info-badge-card').each(function(index) {
        var card = $(this);
        setTimeout(function() {
            card.css({
                'opacity': '1',
                'transform': 'translateY(0)'
            });
        }, 300 + (index * 100));
    });
});

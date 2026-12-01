
document.addEventListener('DOMContentLoaded', function() {

    const painelFiltros = document.getElementById('painelFiltros');
    const abrirFiltros = document.getElementById('abrirFiltros');
    const fecharFiltros = document.getElementById('fecharFiltros');

    if (painelFiltros && abrirFiltros && fecharFiltros) {

        function abrirPainel() {
            painelFiltros.hidden = false;
            document.body.classList.add('no-scroll');
        }

        function fecharPainel() {
            painelFiltros.hidden = true;
            document.body.classList.remove('no-scroll');
        }

        abrirFiltros.addEventListener('click', abrirPainel);
        fecharFiltros.addEventListener('click', fecharPainel);

        painelFiltros.addEventListener('click', function(e) {
            if (e.target === painelFiltros) {
                fecharPainel();
            }
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && !painelFiltros.hidden) {
                fecharPainel();
            }
        });
    }

});


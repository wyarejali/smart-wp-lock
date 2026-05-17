/**
 * Smart WP Lock — Lock Screen JS
 */
( function () {
    document.addEventListener( 'DOMContentLoaded', function () {

        // Show / hide password toggle
        var toggleBtn = document.querySelector( '.swpl-toggle' );
        if ( ! toggleBtn ) return;

        var targetId = toggleBtn.getAttribute( 'data-target' );
        var input    = document.getElementById( targetId );
        var iconShow = toggleBtn.querySelector( '.swpl-eye-show' );
        var iconHide = toggleBtn.querySelector( '.swpl-eye-hide' );

        if ( ! input ) return;

        toggleBtn.addEventListener( 'click', function () {
            var isPw   = input.type === 'password';
            input.type = isPw ? 'text' : 'password';
            if ( iconShow ) iconShow.style.display = isPw ? 'none' : '';
            if ( iconHide ) iconHide.style.display = isPw ? ''     : 'none';
            toggleBtn.setAttribute( 'aria-label', isPw ? 'Hide password' : 'Show password' );
            input.focus();
        } );

        // Auto-focus
        input.focus();

    } );
} )();

( function ( blocks, element ) {
    blocks.registerBlockType( 'webshop-keurmerk/badge', {
        title: 'Webshop Keurmerk',
        icon: 'awards',
        category: 'widgets',
        description: 'Toont het Webshop Keurmerk-logo en je reviewwidget op deze plek.',
        edit: function () {
            return element.createElement(
                'div',
                { style: { padding: '12px', border: '1px dashed #EC0089', borderRadius: '4px' } },
                'Webshop Keurmerk-logo en reviewwidget (zichtbaar op de site zelf)'
            );
        },
        save: function () {
            return null;
        }
    } );
} )( window.wp.blocks, window.wp.element );

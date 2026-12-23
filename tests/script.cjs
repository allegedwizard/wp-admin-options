// Runs assets/js/wp-admin-options.js without a browser. Reads a JSON object
// { templates } from stdin and prints what test-script.php checks.
const fs = require( 'fs' );
const path = require( 'path' );
const vm = require( 'vm' );

const assets = path.join( __dirname, '..', 'assets' );
const input = JSON.parse( fs.readFileSync( 0, 'utf8' ) );
const apps = {};
let last = null;

// jQuery is only asked to wait and to enhance controls: any call returns itself.
const anything = new Proxy( function() {}, { get: ( target, name ) => 'fn' === name ? {} : anything, apply: () => anything } );
const window = {
    jQuery: anything,
    $: anything,
    addEventListener() {},
    Vue: { createApp: ( options ) => ( { mount: ( root ) => { last = { options, root }; } } ) },
};
window.window = window;
window.document = { addEventListener() {}, querySelector: () => null, querySelectorAll: () => [], getElementById: () => null };
const context = vm.createContext( window );
vm.runInContext( fs.readFileSync( path.join( assets, 'js/wp-admin-options.js' ), 'utf8' ), context );

const labels = { 1: '<img src=x onerror="xss()">', 2: 'Tom & Jerry', 3: 'Tom &amp; Jerry &#8211; it\'s', 4: null };
for ( const name of [ 'SelectOption', 'PostTypeSelectOption', 'TaxonomySelectOption', 'UserSelectOption' ] ) {
    window.WPAdminOptions[ name ]( { key: 'k', mode: 'multiple', items: [], options: labels, adminUrl: '/wp-admin/', homeUrl: '/', taxonomy: 'genre' } );
    const title = ( id ) => last.options.methods.formatPostTitle.call( { posts: labels }, id, 0 );
    apps[ name ] = { root: last.root, titles: [ 1, 2, 3, 4, 5 ].map( title ), hostileId: title( '1" onmouseover="xss()' ) };
}

// The template compiler of the Vue this package ships.
const decode = ( text ) => text.replace( /&(?:lt|gt|quot|amp|#0*39|#0*123|#x0*7b);/gi, ( entity ) => ( { '&lt;': '<', '&gt;': '>', '&quot;': '"', '&amp;': '&' }[ entity ] || ( /39/.test( entity ) ? '\'' : '{' ) ) );
const element = () => ( { set innerHTML( html ) { this.textContent = decode( html ); this.children = [ { getAttribute: () => decode( html.slice( 10, -2 ) ) } ]; } } );
const browser = vm.createContext( { document: { createElement: element, createElementNS: element }, console } );
vm.runInContext( fs.readFileSync( path.join( assets, 'vendor/vue/vue.global.prod.js' ), 'utf8' ) + ';this.Vue = Vue;', browser );
const compiled = {};
for ( const [ name, template ] of Object.entries( input.templates ) ) {
    compiled[ name ] = String( browser.Vue.compile( template ) );
}

process.stdout.write( JSON.stringify( { apps, compiled } ) );

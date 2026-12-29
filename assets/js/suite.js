/**
 * Suite showcase: the map, the bench, the lead scorer, the ability list and
 * the workflow visualizer. Markup and first paint come from inc/suite.php.
 *
 * Plain ESM, like mcp-playground.js: this theme has no build step.
 *
 * Assigning to an inherited key from a nested context would create a copy on
 * the nested one. So everything a component shares sits one level down, in an
 * object its nested contexts reach and change: `map`, `bench`, `flows`, `live`.
 */

import { store, getContext, getElement, withSyncEvent } from '@wordpress/interactivity';

const STEP_KEYS = { ArrowDown: 1, ArrowRight: 1, ArrowUp: -1, ArrowLeft: -1 };
const reduced = window.matchMedia( '(prefers-reduced-motion: reduce)' );

/** Running "Play all steps" timers, by workflow. */
const flowTimers = new Map();

/** Size a preview frame to what it holds, within limits. */
const fitFrame = ( frame ) => {
	try {
		const page = frame.contentDocument;
		const main = page?.querySelector( 'main' );
		if ( ! main ) {
			return;
		}
		const box = frame.closest( '.vd-bench__frame' );
		const height = Math.ceil( main.getBoundingClientRect().height );
		box.style.setProperty( '--h', `${ Math.min( 900, Math.max( 320, height ) ) }px` );
	} catch {
		// A Playground frame is another site: keep the height PHP gave it.
	}
};

const stopFlow = ( flow, live ) => {
	window.clearInterval( flowTimers.get( flow ) );
	flowTimers.delete( flow );
	live.playing = false;
};

const { state } = store( 'voyager-demo/suite', {
	state: {
		/* The map */
		get isPicked() {
			const { id, map } = getContext();
			return id === map.picked;
		},
		get isNotPicked() {
			return ! state.isPicked;
		},
		get tabIndex() {
			return state.isPicked ? 0 : -1;
		},
		get mapState() {
			const { id, map, linked } = getContext();
			if ( id === map.picked ) {
				return 'on';
			}
			return linked[ map.picked ].includes( id ) ? 'linked' : 'off';
		},

		/* The bench and the ability list */
		get item() {
			const { items, bench } = getContext();
			return items[ bench.shown ];
		},
		get frameSrc() {
			const { items, bench } = getContext();
			return bench.started ? items[ bench.shown ].url : undefined;
		},
		get isShown() {
			const { id, bench } = getContext();
			return id === bench.shown;
		},
		get isWidth() {
			const { w, bench } = getContext();
			return w === bench.width;
		},
		get isFiltered() {
			const { find, bench } = getContext();
			return ! bench.query.split( ' ' ).every( ( word ) => find.includes( word ) );
		},

		/* Workflows */
		get isOpenFlow() {
			const { flow, flows } = getContext();
			return flow === flows.open;
		},
		get isOtherFlow() {
			return ! state.isOpenFlow;
		},
		get isReached() {
			const { i, live } = getContext();
			return i <= live.step;
		},
		get isStep() {
			const { i, live } = getContext();
			return i === live.step ? 'step' : 'false';
		},
		get isNotStep() {
			const { i, live } = getContext();
			return i !== live.step;
		},
		get atStart() {
			return getContext().live.step === 0;
		},
		get atEnd() {
			const { live, spots } = getContext();
			return live.step === spots.length - 1;
		},
		get tokenLeft() {
			const { live, spots } = getContext();
			return `${ spots[ live.step ][ 0 ] }%`;
		},
		get tokenTop() {
			const { live, spots } = getContext();
			return `${ spots[ live.step ][ 1 ] }%`;
		},
		get playLabel() {
			return getContext().live.playing ? 'Stop' : 'Play all steps';
		},
	},

	actions: {
		/* The map */
		pick() {
			const { id, map } = getContext();
			map.picked = id;
		},
		tabKeys: withSyncEvent( ( event ) => {
			const { key: pressed, currentTarget: tab } = event;
			const step = STEP_KEYS[ pressed ];
			if ( ! step ) {
				return;
			}
			event.preventDefault();
			const tabs = [ ...tab.parentElement.children ];
			const next = tabs[ ( tabs.indexOf( tab ) + step + tabs.length ) % tabs.length ];
			getContext().map.picked = next.dataset.part;
			next.focus();
		} ),

		/* The bench */
		show() {
			const { id, bench } = getContext();
			const { ref } = getElement();
			bench.shown = id;
			window.history.replaceState( null, '', `#${ id }` );
			if ( window.matchMedia( '(max-width: 860px)' ).matches ) {
				ref.closest( '.vd-bench' )
					.querySelector( '.vd-bench__show' )
					.scrollIntoView( { behavior: reduced.matches ? 'auto' : 'smooth' } );
			}
		},
		width() {
			const { w, bench } = getContext();
			const frame = getElement().ref.closest( '.vd-bench__show' ).querySelector( 'iframe' );
			bench.width = w;
			window.setTimeout( () => fitFrame( frame ), 350 );
		},
		start() {
			getContext().bench.started = true;
		},
		fit() {
			fitFrame( getElement().ref );
		},
		find( event ) {
			getContext().bench.query = event.target.value.trim().toLowerCase();
		},
		*copy() {
			const { bench, items } = getContext();
			try {
				yield window.navigator.clipboard.writeText( items[ bench.shown ].copy );
				bench.copyLabel = 'Copied';
			} catch {
				bench.copyLabel = 'Copying is blocked here';
			}
			yield new Promise( ( done ) => {
				window.setTimeout( done, 2000 );
			} );
			bench.copyLabel = 'Copy block markup';
		},

		/* The lead scorer */
		score() {
			const { ref } = getElement();
			const { result, scores } = getContext();
			const data = new window.FormData( ref.form );
			const bits = data.getAll( 'vd-detail' ).reduce( ( sum, bit ) => sum + Number( bit ), 0 );
			result.score = scores[ `${ data.get( 'vd-action' ) }|${ data.get( 'vd-source' ) }|${ bits }` ];
		},
		stop: withSyncEvent( ( event ) => event.preventDefault() ),

		/* Workflows */
		openFlow() {
			const { flow, flows } = getContext();
			flows.open = flow;
			window.history.replaceState( null, '', `#${ flow }` );
		},
		jump() {
			const { flow, live, i } = getContext();
			stopFlow( flow, live );
			live.step = i;
		},
		back() {
			const { flow, live } = getContext();
			stopFlow( flow, live );
			live.step = Math.max( 0, live.step - 1 );
		},
		next() {
			const { flow, live, spots } = getContext();
			stopFlow( flow, live );
			live.step = Math.min( spots.length - 1, live.step + 1 );
		},
		play() {
			const { flow, live, spots } = getContext();
			if ( live.playing ) {
				stopFlow( flow, live );
				return;
			}
			live.step = 0;
			live.playing = true;
			flowTimers.set(
				flow,
				window.setInterval( () => {
					live.step += 1;
					if ( live.step >= spots.length - 1 ) {
						stopFlow( flow, live );
					}
				}, 2600 )
			);
		},
	},

	callbacks: {
		/** Show the item named in the address, so any bench item can be linked. */
		bench() {
			const { items, bench } = getContext();
			const id = window.location.hash.slice( 1 );
			if ( items[ id ] ) {
				bench.shown = id;
			}
			// The first frame can finish loading before this module runs.
			fitFrame( getElement().ref.querySelector( 'iframe' ) );
		},
		flowFromHash() {
			const { flows } = getContext();
			const open = () => {
				const id = window.location.hash.slice( 1 );
				if ( id && document.getElementById( id )?.classList.contains( 'vd-flow' ) ) {
					flows.open = id;
				}
			};
			open();
			window.addEventListener( 'hashchange', open );
			return () => window.removeEventListener( 'hashchange', open );
		},
	},
} );

/**
 * MCP playground — Interactivity API view module (TK-2162).
 *
 * Plain ESM. `@wordpress/interactivity` resolves through the import map that
 * WordPress prints for script modules, so this file ships unbundled — this
 * theme has no npm pipeline and does not need one for this.
 *
 * Two deliberate choices worth knowing before editing:
 *
 * 1. Selection lives in global store state, not in element context. Writing
 *    to a context property from inside a nested context creates an own
 *    property on the *inner* context instead of updating the outer one, so a
 *    shared "which tool is selected" value in context would silently stop
 *    working the moment it was set from a tool button. Each button carries
 *    only its own `tool` in context and compares against `state.selected`.
 *
 * 2. The initial hidden/selected attributes are rendered by PHP, not derived
 *    here. Server-side directive processing cannot evaluate these getters
 *    (they are JS), so it would strip the attributes it could not resolve and
 *    every panel would flash open before hydration. The pattern emits the
 *    correct first-paint state and this module takes over from there.
 */

import { store, getContext } from '@wordpress/interactivity';

/**
 * Fill %1$s / %2$s placeholders in a translated string.
 *
 * The strings come from PHP translation functions, so they keep PHP's
 * positional syntax rather than being reworded for JS.
 *
 * @param {string} template Translated string with positional placeholders.
 * @param {...(string|number)} values Replacements, in order.
 * @return {string} The filled string.
 */
const format = ( template, ...values ) =>
	values.reduce(
		( out, value, index ) => out.replaceAll( `%${ index + 1 }$s`, String( value ) ),
		String( template )
	);

/**
 * POST to one of this site's own routes and return the parsed answer. Throws
 * with the route's own message when the call failed.
 *
 * @param {string} url  Route URL.
 * @param {Object} body Request body.
 * @return {Promise<Object>} The answer.
 */
const post = async ( url, body ) => {
	const response = await fetch( url, {
		method: 'POST',
		headers: { 'Content-Type': 'application/json' },
		body: JSON.stringify( body ),
	} );
	const payload = await response.json();

	if ( ! response.ok ) {
		throw new Error( payload?.message || `HTTP ${ response.status }` );
	}

	return payload;
};

/**
 * Drop the last answer. An answer left under a request that did not produce
 * it would read as though it had.
 */
const clearAnswer = () => {
	state.status = 'idle';
	state.response = '';
	state.highlights = [];
	state.error = '';
	state.latency = '';
};

const { state } = store( 'voyager-demo/mcp-playground', {
	state: {
		/** Whether the element's own tool is the selected one. */
		get isSelected() {
			return getContext().tool === state.selected;
		},
		get isNotSelected() {
			return getContext().tool !== state.selected;
		},
		get isCalling() {
			return state.status === 'calling';
		},
		get hasNoResponse() {
			return state.status !== 'done';
		},
		get hasNoError() {
			return state.status !== 'error';
		},
		/** The idle line stays up until a call lands. */
		get hasResponseOrError() {
			return state.status === 'done' || state.status === 'error';
		},
		get buttonLabel() {
			return state.status === 'calling' ? state.callingLabel : state.runLabel;
		},
		get isSequenceCalling() {
			return state.sequenceStatus === 'calling';
		},
		get sequenceButtonLabel() {
			return state.isSequenceCalling ? state.callingLabel : state.sequenceLabel;
		},
		/**
		 * The field's current value. Without this binding a re-render puts the
		 * first-paint value back over what the visitor typed.
		 */
		get fieldValue() {
			const { tool, field } = getContext();
			return state.changed[ tool ]?.[ field ] ?? state.arguments[ tool ][ field ];
		},
		/** The JSON-RPC body this site sends for the panel's tool. */
		get requestPreview() {
			const { tool } = getContext();
			const args = { ...state.arguments[ tool ], ...state.changed[ tool ] };
			const params = { name: tool };

			if ( Object.keys( args ).length ) {
				params.arguments = args;
			}

			return JSON.stringify( { jsonrpc: '2.0', id: 1, method: 'tools/call', params }, null, 4 );
		},
	},

	actions: {
		select() {
			const { tool } = getContext();

			if ( tool === state.selected || state.status === 'calling' ) {
				return;
			}

			state.selected = tool;
			clearAnswer();
		},

		/** Take a visitor's change to one argument, keeping its type. */
		setField( event ) {
			const { tool, field } = getContext();
			const { value } = event.target;
			const isNumber = typeof state.arguments[ tool ][ field ] === 'number';

			state.changed = {
				...state.changed,
				[ tool ]: { ...state.changed[ tool ], [ field ]: isNumber ? Number( value ) : value },
			};
			clearAnswer();
		},

		/**
		 * Run the selected tool. The route decides live or recorded; this only
		 * reports what it was told, and never a time it did not measure.
		 */
		*run() {
			if ( state.status === 'calling' ) {
				return;
			}

			clearAnswer();
			state.status = 'calling';

			const startedAt = performance.now();

			try {
				const payload = yield post( state.endpoint, {
					tool: state.selected,
					input: { ...state.changed[ state.selected ] },
				} );
				const roundTrip = Math.round( performance.now() - startedAt );

				state.response = JSON.stringify( payload.result, null, 2 );
				state.highlights = payload.highlights;
				state.latency =
					payload.mode === 'live'
						? format( state.liveLatency, payload.upstream_ms, roundTrip )
						: format( state.recordedLatency, roundTrip );
				state.status = 'done';
			} catch ( error ) {
				state.error = `${ state.failedLabel } ${ error.message }`;
				state.status = 'error';
			}
		},

		/** Run the three-step sequence. */
		*runSequence() {
			if ( state.isSequenceCalling ) {
				return;
			}

			state.sequenceStatus = 'calling';
			state.sequenceSteps = [];
			state.sequenceVerdict = '';
			state.sequenceError = '';

			try {
				const payload = yield post( `${ state.endpoint }/sequence`, {} );

				state.sequenceSteps = payload.steps.map( ( step ) => ( {
					...step,
					raw: JSON.stringify( step.raw, null, 2 ),
				} ) );
				state.sequenceVerdict = payload.verdict;
			} catch ( error ) {
				state.sequenceError = `${ state.failedLabel } ${ error.message }`;
			}

			state.sequenceStatus = 'idle';
		},
	},
} );

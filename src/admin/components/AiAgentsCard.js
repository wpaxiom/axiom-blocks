/**
 * AI agents card on the Settings tab: the switch, the MCP Adapter plugin, the
 * server URL and the application password link. The switch saves right away.
 */

import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';
import {
	AlertIcon,
	copyText,
	Msg,
	Row,
	SR,
	TickIcon,
	Toggle,
	XCircleIcon,
} from './ui';
import { link } from '../links';

const ADAPTER = 'mcp-adapter/mcp-adapter';

export function AiAgentsCard( { state, onChange, showToast } ) {
	const [ saving, setSaving ] = useState( false );
	const [ installing, setInstalling ] = useState( false );
	const [ adapterError, setAdapterError ] = useState( '' );
	const on = state.supported && state.enabled;
	const missing = state.adapter === 'missing';

	const toggle = async () => {
		setSaving( true );
		try {
			const res = await apiFetch( {
				path: '/axiom-blocks/v1/ai-agents',
				method: 'POST',
				data: { enabled: ! state.enabled },
			} );
			onChange( res );
			showToast?.(
				res.enabled
					? __( 'AI agents are turned on.', 'axiom-blocks' )
					: __( 'AI agents are turned off.', 'axiom-blocks' )
			);
		} catch {
			showToast?.(
				__( 'Failed to save settings.', 'axiom-blocks' ),
				'error'
			);
		} finally {
			setSaving( false );
		}
	};

	// Core's plugins route installs from WordPress.org and activates.
	const setUpAdapter = async () => {
		setInstalling( true );
		setAdapterError( '' );
		try {
			await apiFetch( {
				path: missing
					? '/wp/v2/plugins'
					: `/wp/v2/plugins/${ ADAPTER }`,
				method: missing ? 'POST' : 'PUT',
				data: missing
					? { slug: 'mcp-adapter', status: 'active' }
					: { status: 'active' },
			} );
			onChange( { ...state, adapter: 'active' } );
		} catch ( err ) {
			setAdapterError( err?.message || '' );
		} finally {
			setInstalling( false );
		}
	};

	const copyUrl = () =>
		copyText( state.serverUrl )
			.then( () =>
				showToast?.( __( 'Server URL copied.', 'axiom-blocks' ) )
			)
			.catch( () =>
				showToast?.(
					__(
						'Could not copy. Select the text and copy it by hand.',
						'axiom-blocks'
					),
					'error'
				)
			);

	let adapterLabel = missing
		? __( 'Install and activate', 'axiom-blocks' )
		: __( 'Activate', 'axiom-blocks' );
	if ( installing ) {
		adapterLabel = missing
			? __( 'Installing…', 'axiom-blocks' )
			: __( 'Activating…', 'axiom-blocks' );
	}

	let adapterControl = (
		<button
			type="button"
			className="ab-btn-primary ab-focus"
			onClick={ setUpAdapter }
			disabled={ installing }
		>
			{ installing && <span className="ab-spinner" aria-hidden="true" /> }
			{ adapterLabel }
		</button>
	);
	if ( state.adapter === 'active' ) {
		adapterControl = (
			<span className="ab-pill ab-pill--ok">
				<TickIcon size={ 12 } strokeWidth={ 2.5 } />
				{ __( 'Active', 'axiom-blocks' ) }
			</span>
		);
	} else if ( ! state.canManage ) {
		adapterControl = (
			<span className="ab-muted">
				{ __(
					'Ask a network or site administrator to install and activate it.',
					'axiom-blocks'
				) }
			</span>
		);
	}

	return (
		<div className="ab-settings-card ab-settings-card--rows ab-ai">
			<Row
				label={ __( 'AI agents', 'axiom-blocks' ) }
				desc={
					state.supported ? (
						<>
							{ __(
								'Let AI agents such as Claude Code, Codex and Cursor build pages with Axiom blocks over MCP. They sign in as a WordPress user and can only do what that user can.',
								'axiom-blocks'
							) }{ ' ' }
							<a
								className="ab-focus"
								href={ link(
									'ai-agents',
									'settings-ai-agents'
								) }
								target="_blank"
								rel="noopener noreferrer"
							>
								{ __(
									'Setup guide for each agent',
									'axiom-blocks'
								) }
								<SR>
									{ __(
										'(opens in a new tab)',
										'axiom-blocks'
									) }
								</SR>
							</a>
						</>
					) : (
						__( 'Requires WordPress 6.9 or later.', 'axiom-blocks' )
					)
				}
			>
				<Toggle
					label={ __( 'AI agents', 'axiom-blocks' ) }
					on={ on }
					disabled={ ! state.supported || saving }
					onChange={ toggle }
				/>
			</Row>

			{ on && (
				<>
					<Row
						label={ __( 'MCP Adapter plugin', 'axiom-blocks' ) }
						desc={ __(
							'The WordPress.org plugin that agents connect through.',
							'axiom-blocks'
						) }
						after={
							adapterError && (
								<Msg
									tone="err"
									icon={ <XCircleIcon size={ 15 } /> }
									className="ab-msg--compact"
								>
									{ adapterError }
								</Msg>
							)
						}
					>
						{ adapterControl }
					</Row>
					<Row
						label={ __( 'Server URL', 'axiom-blocks' ) }
						htmlFor="ab-ai-url"
						desc={ __(
							'Add it to your agent as an MCP server.',
							'axiom-blocks'
						) }
						after={
							<div className="ab-inline ab-ai__url">
								<input
									id="ab-ai-url"
									type="text"
									readOnly
									className="ab-input"
									value={ state.serverUrl }
									onFocus={ ( e ) => e.target.select() }
								/>
								<button
									type="button"
									className="ab-btn-ghost ab-btn-ghost--lg ab-focus"
									onClick={ copyUrl }
								>
									{ __( 'Copy', 'axiom-blocks' ) }
								</button>
							</div>
						}
					/>
					<Row
						label={ __( 'Application password', 'axiom-blocks' ) }
						desc={ __(
							'Agents sign in with your username and an application password. Revoke the password to disconnect an agent.',
							'axiom-blocks'
						) }
						after={
							! state.passwords && (
								<Msg
									tone="warn"
									icon={ <AlertIcon size={ 15 } /> }
									className="ab-msg--compact"
								>
									{ __(
										'Application passwords are not available for your account. They need HTTPS, and a security plugin can turn them off.',
										'axiom-blocks'
									) }
								</Msg>
							)
						}
					>
						{ state.passwords && (
							<a
								href={ state.profileUrl }
								className="ab-btn-ghost ab-btn-ghost--lg ab-focus"
							>
								{ __( 'Create a password', 'axiom-blocks' ) }
							</a>
						) }
					</Row>
				</>
			) }
		</div>
	);
}

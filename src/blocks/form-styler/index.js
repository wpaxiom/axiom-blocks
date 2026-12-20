import { __, sprintf } from '@wordpress/i18n';
import { useEffect, useState } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';
import { addQueryArgs } from '@wordpress/url';
import { useBlockProps } from '@wordpress/block-editor';
import { PanelBody } from '@wordpress/components';
import { ABSelectControl, ABToggleControl } from '../../components/ABControls';
import { ABInspectorGroups } from '../../components/ABInspectorGroups';
import { color, corners, edge, px } from '../../components/designParts';
import { getSpacingStyle } from '../../components/SpacingPanel';
import { styleVars } from '../../components/styleVars';
import { resolveResponsive, useDeviceType } from '../../components/responsive';
import { BlockIcon } from '../../blockIcons';
import {
	DisabledBlockMessage,
	isBlockEnabled,
} from '../../components/DisabledBlockMessage';
import { formCss } from './css';
import VARS from './vars.json';

const API = '/axiom-blocks/v1/form-styler';

/* Where each plugin edits a form. */
const EDIT_URL = {
	cf7: ( id ) => `admin.php?page=wpcf7&post=${ id }&action=edit`,
	wpforms: ( id ) =>
		`admin.php?page=wpforms-builder&view=fields&form_id=${ id }`,
	fluent: ( id ) =>
		`admin.php?page=fluent_forms&route=editor&form_id=${ id }`,
};

let catalog = null;
function useCatalog() {
	const [ data, setData ] = useState( catalog );
	useEffect( () => {
		if ( catalog ) {
			return;
		}
		apiFetch( { path: `${ API }/forms` } )
			.then( ( res ) => {
				catalog = res.plugins || [];
				setData( catalog );
			} )
			.catch( () => setData( [] ) );
	}, [] );
	return data;
}

function usePreview( plugin, formId, showTitle ) {
	const [ state, setState ] = useState( { key: '', html: '' } );
	const key = `${ plugin }:${ formId }:${ showTitle ? 1 : 0 }`;
	useEffect( () => {
		if ( ! plugin || ! formId ) {
			return;
		}
		let live = true;
		apiFetch( {
			path: addQueryArgs( `${ API }/preview`, {
				plugin,
				id: formId,
				title: showTitle,
			} ),
		} )
			.then(
				( res ) => live && setState( { key, html: res.html || '' } )
			)
			.catch( () => live && setState( { key, html: '' } ) );
		return () => {
			live = false;
		};
	}, [ key ] ); // eslint-disable-line react-hooks/exhaustive-deps -- key covers all three inputs.
	return state.key === key ? state.html : null;
}

const design = ( a ) => ( {
	block: 'fs',
	targets: [
		{
			noun: __( 'Form', 'axiom-blocks' ),
			background: { full: true, prefix: 'form' },
			border: edge( 'form' ),
			radius: corners( 'form' ),
			shadow: { bind: 'formShadow' },
			padding: { type: 'formPadding', responsive: true },
		},
		! a.hideLabels && {
			noun: __( 'Labels', 'axiom-blocks' ),
			colors: [ color( 'labelColor' ) ],
			typography: 'label',
			ranges: [ px( 'labelGap', __( 'Gap', 'axiom-blocks' ), 48 ) ],
		},
		{
			noun: __( 'Fields', 'axiom-blocks' ),
			states: [ 'focus' ],
			colors: [
				color( 'fieldColor' ),
				{
					...color(
						'fieldPlaceholder',
						__( 'Placeholder', 'axiom-blocks' )
					),
					static: true,
				},
			],
			background: { bind: 'fieldBg' },
			typography: 'field',
			border: edge( 'field', { stateBind: {} } ),
			radius: corners( 'field' ),
			shadow: { bind: 'fieldShadow' },
			padding: { type: 'fieldPadding' },
			ranges: [
				px( 'fieldGap', __( 'Gap', 'axiom-blocks' ), 80, {
					responsive: true,
				} ),
			],
		},
		{
			noun: __( 'Choices', 'axiom-blocks' ),
			colors: [
				color( 'choiceAccent', __( 'Accent', 'axiom-blocks' ) ),
				color( 'choiceColor' ),
			],
			typography: 'choice',
		},
		a.plugin !== 'cf7' && {
			noun: __( 'Help text', 'axiom-blocks' ),
			colors: [ color( 'helpColor' ) ],
			typography: 'help',
		},
		{
			noun: __( 'Button', 'axiom-blocks' ),
			states: [ 'hover' ],
			align: a.buttonWidth !== 'full' && {
				bind: 'buttonAlign',
				label: __( 'Alignment', 'axiom-blocks' ),
				responsive: true,
				full: false,
			},
			colors: [ color( 'buttonColor' ) ],
			background: { bind: 'buttonBg' },
			typography: 'button',
			border: edge( 'button', { stateBind: {} } ),
			radius: corners( 'button' ),
			shadow: { bind: 'buttonShadow' },
			padding: { type: 'buttonPadding' },
		},
		{
			noun: __( 'Messages', 'axiom-blocks' ),
			colors: [
				color( 'errorColor', __( 'Field error', 'axiom-blocks' ) ),
				color( 'successColor', __( 'Success text', 'axiom-blocks' ) ),
				color(
					'successBg',
					__( 'Success background', 'axiom-blocks' )
				),
				color( 'failColor', __( 'Failure text', 'axiom-blocks' ) ),
				color( 'failBg', __( 'Failure background', 'axiom-blocks' ) ),
			],
			typography: 'message',
			radius: corners( 'message' ),
			padding: { type: 'messagePadding' },
		},
	].filter( Boolean ),
} );

function FormSettings( { attributes, setAttributes, plugins } ) {
	const a = attributes;
	const active = ( plugins || [] ).filter( ( p ) => p.active );
	const current = ( plugins || [] ).find( ( p ) => p.id === a.plugin );
	const forms = current?.forms || [];

	return (
		<>
			<PanelBody title={ __( 'Form', 'axiom-blocks' ) }>
				{ plugins === null && (
					<p className="ab-ctrl__help">
						{ __( 'Loading forms…', 'axiom-blocks' ) }
					</p>
				) }
				{ plugins && ! active.length && (
					<p className="ab-ctrl__help">
						{ __(
							'Install and activate Contact Form 7, WPForms or Fluent Forms to style one of their forms here.',
							'axiom-blocks'
						) }
					</p>
				) }
				{ plugins && active.length > 0 && (
					<>
						<ABSelectControl
							label={ __( 'Form plugin', 'axiom-blocks' ) }
							value={ a.plugin }
							options={ [
								{
									value: '',
									label: __( 'Choose…', 'axiom-blocks' ),
								},
								...active.map( ( p ) => ( {
									value: p.id,
									label: p.label,
								} ) ),
							] }
							onChange={ ( v ) =>
								setAttributes( { plugin: v, formId: 0 } )
							}
						/>
						{ a.plugin && (
							<ABSelectControl
								label={ __( 'Form', 'axiom-blocks' ) }
								value={ String( a.formId || '' ) }
								options={ [
									{
										value: '',
										label: forms.length
											? __( 'Choose…', 'axiom-blocks' )
											: __(
													'No published forms',
													'axiom-blocks'
											  ),
									},
									...forms.map( ( f ) => ( {
										value: String( f.id ),
										label:
											f.title ||
											sprintf(
												/* translators: %d: form ID. */
												__( 'Form %d', 'axiom-blocks' ),
												f.id
											),
									} ) ),
								] }
								onChange={ ( v ) =>
									setAttributes( {
										formId: parseInt( v, 10 ) || 0,
									} )
								}
							/>
						) }
						{ a.plugin === 'wpforms' && a.formId > 0 && (
							<ABToggleControl
								label={ __(
									'Show title and description',
									'axiom-blocks'
								) }
								checked={ !! a.showTitle }
								onChange={ ( v ) =>
									setAttributes( { showTitle: v } )
								}
							/>
						) }
						{ a.plugin && a.formId > 0 && EDIT_URL[ a.plugin ] && (
							<div className="ab-btn-row">
								<a
									className="ab-btn ab-btn--secondary"
									href={ EDIT_URL[ a.plugin ]( a.formId ) }
									target="_blank"
									rel="noreferrer"
								>
									{ __( 'Edit this form', 'axiom-blocks' ) }
								</a>
							</div>
						) }
					</>
				) }
			</PanelBody>
			<PanelBody
				title={ __( 'Fields', 'axiom-blocks' ) }
				initialOpen={ false }
			>
				<ABToggleControl
					label={ __( 'Hide labels', 'axiom-blocks' ) }
					help={ __(
						'Screen readers still read them.',
						'axiom-blocks'
					) }
					checked={ !! a.hideLabels }
					onChange={ ( v ) => setAttributes( { hideLabels: v } ) }
				/>
				<ABToggleControl
					label={ __( 'Hide placeholders', 'axiom-blocks' ) }
					checked={ !! a.hidePlaceholders }
					onChange={ ( v ) =>
						setAttributes( { hidePlaceholders: v } )
					}
				/>
				<ABSelectControl
					label={ __( 'Field width', 'axiom-blocks' ) }
					value={ a.fieldWidth }
					options={ [
						{ value: 'auto', label: __( 'Auto', 'axiom-blocks' ) },
						{ value: 'full', label: __( 'Full', 'axiom-blocks' ) },
					] }
					onChange={ ( v ) => setAttributes( { fieldWidth: v } ) }
				/>
				<ABSelectControl
					label={ __( 'Button width', 'axiom-blocks' ) }
					value={ a.buttonWidth }
					options={ [
						{ value: 'auto', label: __( 'Auto', 'axiom-blocks' ) },
						{ value: 'full', label: __( 'Full', 'axiom-blocks' ) },
					] }
					onChange={ ( v ) => setAttributes( { buttonWidth: v } ) }
				/>
			</PanelBody>
		</>
	);
}

function FormView( { attributes, clientId, plugins } ) {
	const a = attributes;
	const device = useDeviceType();
	const html = usePreview( a.plugin, a.formId, a.showTitle );
	const instance = `ab-fs-e${ clientId.replace( /-/g, '' ).slice( 0, 10 ) }`;
	const blockProps = useBlockProps( {
		className: [
			'ab-fs',
			a.plugin && `ab-fs--${ a.plugin }`,
			instance,
			a.hideLabels && 'ab-fs--hide-labels',
			a.hidePlaceholders && 'ab-fs--hide-placeholders',
			a.fieldWidth === 'full' && 'ab-fs--field-full',
			a.buttonWidth === 'full' && 'ab-fs--button-full',
		]
			.filter( Boolean )
			.join( ' ' ),
		style: {
			...styleVars( a, VARS, device ),
			...getSpacingStyle( a, device ),
		},
	} );

	let notice = '';
	if ( plugins && ! plugins.some( ( p ) => p.active ) ) {
		notice = __(
			'Form Styler styles forms made with Contact Form 7, WPForms or Fluent Forms. Install and activate one of them first.',
			'axiom-blocks'
		);
	} else if ( ! a.plugin || ! a.formId ) {
		notice = __(
			'Choose a form plugin and a form in the sidebar.',
			'axiom-blocks'
		);
	} else if ( html === '' ) {
		notice = __(
			'This form could not be found. It may have been deleted, or its plugin turned off.',
			'axiom-blocks'
		);
	}

	if ( notice || html === null ) {
		return (
			<div { ...blockProps }>
				<p className="ab-fs__notice">
					{ notice || __( 'Loading the form…', 'axiom-blocks' ) }
				</p>
			</div>
		);
	}

	const css = formCss( a.plugin, `.ab-fs.${ instance }`, ( key ) =>
		resolveResponsive( a, key, device )
	);

	return (
		<div { ...blockProps }>
			{ css && <style>{ css }</style> }
			<div
				className="ab-fs__preview"
				inert=""
				// eslint-disable-next-line react/no-danger -- markup rendered by the form plugin through the editor-only preview route.
				dangerouslySetInnerHTML={ { __html: html } }
			/>
		</div>
	);
}

function FormStylerEdit( props ) {
	const plugins = useCatalog();
	if ( ! isBlockEnabled( 'form-styler' ) ) {
		return <DisabledBlockMessage blockName="Form Styler" />;
	}
	return (
		<>
			<ABInspectorGroups
				attributes={ props.attributes }
				setAttributes={ props.setAttributes }
				design={ design( props.attributes ) }
				leading={ <FormSettings { ...props } plugins={ plugins } /> }
			/>
			<FormView { ...props } plugins={ plugins } />
		</>
	);
}

export const FormStyler = {
	name: 'axiom-blocks/form-styler',
	settings: {
		title: __( 'Form Styler', 'axiom-blocks' ),
		description: __(
			'Style a form from Contact Form 7, WPForms or Fluent Forms with the Axiom design controls.',
			'axiom-blocks'
		),
		icon: <BlockIcon slug="form-styler" />,
		edit: FormStylerEdit,
		save: () => null,
	},
};

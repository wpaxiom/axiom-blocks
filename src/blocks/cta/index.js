import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	useInnerBlocksProps,
	InnerBlocks,
	store as blockEditorStore,
} from '@wordpress/block-editor';
import { PanelBody } from '@wordpress/components';
import { useDispatch, useRegistry } from '@wordpress/data';
import {
	ABSelectControl,
	ABTextControl,
	ABToggleControl,
} from '../../components/ABControls';
import { ABInspectorGroups } from '../../components/ABInspectorGroups';
import { getBackgroundVars } from '../../components/BackgroundControl';
import { getSpacingStyle } from '../../components/SpacingPanel';
import { useDeviceType, resolveResponsive } from '../../components/responsive';
import { ALIGN_FLEX_MAP } from '../../components/responsiveProps';
import { BlockIcon } from '../../blockIcons';
import {
	DisabledBlockMessage,
	isBlockEnabled,
} from '../../components/DisabledBlockMessage';

const ALLOWED = [ 'axiom-blocks/cta-content', 'axiom-blocks/button-group' ];

/* The secondary button's outline look, as ordinary Advanced Button settings. */
const OUTLINE = {
	textColor: '#7c3aed',
	bgType: 'color',
	bgColor: '#ffffff00',
	borderTopWidth: '2px',
	borderRightWidth: '2px',
	borderBottomWidth: '2px',
	borderLeftWidth: '2px',
	borderColor: '#7c3aed',
	hoverTextColor: '#6d28d9',
	hoverBgType: 'color',
	hoverBgColor: '#7c3aed14',
	hoverBorderColor: '#6d28d9',
	buttonPaddingTop: '10px',
	buttonPaddingRight: '22px',
	buttonPaddingBottom: '10px',
	buttonPaddingLeft: '22px',
};

const TEMPLATE = [
	[
		'axiom-blocks/cta-content',
		{},
		[
			[
				'axiom-blocks/advanced-heading',
				{
					headingText: __( 'Ready to get started?', 'axiom-blocks' ),
					tagName: 'h2',
				},
			],
			[
				'core/paragraph',
				{
					placeholder: __(
						'Tell visitors what they get…',
						'axiom-blocks'
					),
				},
			],
		],
	],
	[
		'axiom-blocks/button-group',
		{ justify: 'center' },
		[
			[
				'axiom-blocks/advanced-button',
				{ text: __( 'Get started', 'axiom-blocks' ) },
			],
			[
				'axiom-blocks/advanced-button',
				{ text: __( 'Learn more', 'axiom-blocks' ), ...OUTLINE },
			],
		],
	],
];

/* Inserter hover preview. */
const EXAMPLE = {
	innerBlocks: [
		{
			name: 'axiom-blocks/cta-content',
			innerBlocks: [
				{
					name: 'axiom-blocks/advanced-heading',
					attributes: {
						headingText: __(
							'Ready to get started?',
							'axiom-blocks'
						),
						tagName: 'h2',
					},
				},
				{
					name: 'core/paragraph',
					attributes: {
						content: __(
							'Set up your first page in a few minutes.',
							'axiom-blocks'
						),
					},
				},
			],
		},
		{
			name: 'axiom-blocks/button-group',
			attributes: { justify: 'center' },
			innerBlocks: [
				{
					name: 'axiom-blocks/advanced-button',
					attributes: { text: __( 'Get started', 'axiom-blocks' ) },
				},
			],
		},
	],
};

const DESIGN = {
	block: 'cta',
	targets: [
		{
			noun: __( 'Box', 'axiom-blocks' ),
			states: [ 'hover' ],
			background: {
				full: true,
				prefix: 'box',
				colorKey: 'bgColor',
				fallback: '#71717a14',
				statePrefix: { hover: 'boxHover' },
				stateColorKey: { hover: 'bgColorHover' },
			},
			border: {
				widthKeys: [
					'borderTopWidth',
					'borderRightWidth',
					'borderBottomWidth',
					'borderLeftWidth',
				],
				styleKey: 'borderStyle',
				colorKey: 'borderColor',
				stateBind: {},
				max: 12,
			},
			radius: {
				keys: [
					'radiusTopLeft',
					'radiusTopRight',
					'radiusBottomRight',
					'radiusBottomLeft',
				],
				defaults: '12px',
				max: 64,
			},
			shadow: { bind: 'boxShadow' },
			size: { panel: true, prefix: 'box' },
			ranges: [
				{
					bind: 'gap',
					label: __( 'Gap', 'axiom-blocks' ),
					min: 0,
					max: 120,
					default: 24,
					responsive: true,
				},
				{
					bind: 'hoverLift',
					label: __( 'Hover lift', 'axiom-blocks' ),
					min: 0,
					max: 24,
					default: 0,
					numeric: true,
				},
			],
		},
		{
			noun: __( 'Content', 'axiom-blocks' ),
			align: {
				bind: 'contentAlign',
				label: __( 'Alignment', 'axiom-blocks' ),
				responsive: true,
				full: false,
			},
			size: {
				bind: 'contentMaxWidth',
				label: __( 'Max width', 'axiom-blocks' ),
				responsive: true,
				defaultUnit: 'px',
			},
		},
	],
};

/* Preview devices on which a split layout stacks, per "Stack below" setting. */
const STACKED_ON = {
	tablet: [ 'Tablet', 'Mobile' ],
	mobile: [ 'Mobile' ],
	never: [],
};

/* Mirrors render.php. */
function getCtaVars( attributes, device ) {
	const a = attributes;
	const at = ( key ) => resolveResponsive( a, key, device ) || undefined;
	const lift = parseInt( a.hoverLift, 10 ) || 0;
	const contentAlign = at( 'contentAlign' );
	return {
		'--ab-cta-bg': a.bgColor || undefined,
		'--ab-cta-bg-h': a.bgColorHover || undefined,
		...getBackgroundVars( a, {
			prefix: 'box',
			varPrefix: '--ab-cta',
			colorKey: 'bgColor',
		} ),
		...getBackgroundVars( a, {
			prefix: 'boxHover',
			varPrefix: '--ab-cta-h',
			varName: '--ab-cta-bg-h',
			colorKey: 'bgColorHover',
		} ),
		'--ab-cta-bs': a.borderStyle || undefined,
		'--ab-cta-bc': a.borderColor || undefined,
		'--ab-cta-bc-h': a.borderColorHover || undefined,
		'--ab-cta-bw-top': a.borderTopWidth || undefined,
		'--ab-cta-bw-right': a.borderRightWidth || undefined,
		'--ab-cta-bw-bottom': a.borderBottomWidth || undefined,
		'--ab-cta-bw-left': a.borderLeftWidth || undefined,
		'--ab-cta-radius-tl': a.radiusTopLeft || undefined,
		'--ab-cta-radius-tr': a.radiusTopRight || undefined,
		'--ab-cta-radius-br': a.radiusBottomRight || undefined,
		'--ab-cta-radius-bl': a.radiusBottomLeft || undefined,
		'--ab-cta-shadow': a.boxShadow || undefined,
		'--ab-cta-shadow-h': a.boxShadowHover || undefined,
		'--ab-cta-lift': lift > 0 ? `-${ lift }px` : undefined,
		'--ab-cta-gap': at( 'gap' ),
		'--ab-cta-content-align': contentAlign,
		'--ab-cta-content-self': ALIGN_FLEX_MAP[ contentAlign ],
		'--ab-cta-content-mw': at( 'contentMaxWidth' ),
		width: at( 'boxWidth' ),
		maxWidth: at( 'boxMaxWidth' ),
		minHeight: at( 'boxMinHeight' ),
	};
}

function CtaInspector( { attributes, setAttributes, clientId } ) {
	const {
		arrangement,
		stackAt,
		actionsSide,
		stackedOrder,
		verticalAlign,
		linkUrl,
		linkNewTab,
		linkNofollow,
		linkSponsored,
		linkLabel,
	} = attributes;
	const registry = useRegistry();
	const { updateBlockAttributes } = useDispatch( blockEditorStore );

	/* Centered boxes start with centered buttons and split ones with left-aligned
	 * buttons. Switching carries that default over and leaves any other choice. */
	const setArrangement = ( next ) => {
		const [ from, to ] =
			next === 'split' ? [ 'center', 'left' ] : [ 'left', 'center' ];
		const groups = registry
			.select( blockEditorStore )
			.getBlocks( clientId )
			.filter(
				( b ) =>
					b.name === 'axiom-blocks/button-group' &&
					b.attributes.justify === from
			)
			.map( ( b ) => b.clientId );
		registry.batch( () => {
			setAttributes( { arrangement: next } );
			if ( next !== arrangement && groups.length ) {
				updateBlockAttributes( groups, { justify: to } );
			}
		} );
	};

	const leading = (
		<>
			<PanelBody
				title={ __( 'Layout', 'axiom-blocks' ) }
				initialOpen={ true }
			>
				<ABSelectControl
					label={ __( 'Arrangement', 'axiom-blocks' ) }
					value={ arrangement }
					options={ [
						{
							label: __( 'Centered', 'axiom-blocks' ),
							value: 'centered',
						},
						{
							label: __( 'Split', 'axiom-blocks' ),
							value: 'split',
						},
					] }
					onChange={ setArrangement }
				/>
				{ arrangement === 'split' && (
					<>
						<ABSelectControl
							label={ __( 'Stack below', 'axiom-blocks' ) }
							value={ stackAt }
							options={ [
								{
									label: __( 'Tablet', 'axiom-blocks' ),
									value: 'tablet',
								},
								{
									label: __( 'Mobile', 'axiom-blocks' ),
									value: 'mobile',
								},
								{
									label: __( 'Never', 'axiom-blocks' ),
									value: 'never',
								},
							] }
							onChange={ ( v ) =>
								setAttributes( { stackAt: v } )
							}
							help={ __(
								'Tablet is 780 px and narrower, which includes most phones. Mobile is 360 px and narrower.',
								'axiom-blocks'
							) }
						/>
						<ABSelectControl
							label={ __( 'Actions side', 'axiom-blocks' ) }
							value={ actionsSide }
							options={ [
								{
									label: __( 'End', 'axiom-blocks' ),
									value: 'end',
								},
								{
									label: __( 'Start', 'axiom-blocks' ),
									value: 'start',
								},
							] }
							onChange={ ( v ) =>
								setAttributes( { actionsSide: v } )
							}
						/>
						<ABSelectControl
							label={ __( 'When stacked', 'axiom-blocks' ) }
							value={ stackedOrder }
							options={ [
								{
									label: __(
										'Content first',
										'axiom-blocks'
									),
									value: 'content-first',
								},
								{
									label: __(
										'Actions first',
										'axiom-blocks'
									),
									value: 'actions-first',
								},
							] }
							onChange={ ( v ) =>
								setAttributes( { stackedOrder: v } )
							}
						/>
					</>
				) }
				<ABSelectControl
					label={ __( 'Vertical align', 'axiom-blocks' ) }
					value={ verticalAlign }
					options={ [
						{
							label: __( 'Start', 'axiom-blocks' ),
							value: 'start',
						},
						{
							label: __( 'Center', 'axiom-blocks' ),
							value: 'center',
						},
						{ label: __( 'End', 'axiom-blocks' ), value: 'end' },
					] }
					onChange={ ( v ) => setAttributes( { verticalAlign: v } ) }
				/>
			</PanelBody>
			<PanelBody
				title={ __( 'Link', 'axiom-blocks' ) }
				initialOpen={ false }
			>
				<ABTextControl
					label={ __( 'Link the whole box', 'axiom-blocks' ) }
					value={ linkUrl }
					onChange={ ( v ) => setAttributes( { linkUrl: v } ) }
					placeholder="https://"
					type="url"
					help={ __(
						'Buttons inside the box keep their own links.',
						'axiom-blocks'
					) }
				/>
				{ linkUrl && (
					<>
						<ABToggleControl
							label={ __( 'Open in new tab', 'axiom-blocks' ) }
							checked={ !! linkNewTab }
							onChange={ ( v ) =>
								setAttributes( { linkNewTab: v } )
							}
						/>
						<ABToggleControl
							label={ __( 'No-follow', 'axiom-blocks' ) }
							checked={ !! linkNofollow }
							onChange={ ( v ) =>
								setAttributes( { linkNofollow: v } )
							}
						/>
						<ABToggleControl
							label={ __( 'Sponsored', 'axiom-blocks' ) }
							checked={ !! linkSponsored }
							onChange={ ( v ) =>
								setAttributes( { linkSponsored: v } )
							}
						/>
						<ABTextControl
							label={ __( 'Accessible label', 'axiom-blocks' ) }
							value={ linkLabel }
							onChange={ ( v ) =>
								setAttributes( { linkLabel: v } )
							}
							help={ __(
								'Read by screen readers. Leave empty to use the heading.',
								'axiom-blocks'
							) }
						/>
					</>
				) }
			</PanelBody>
		</>
	);

	return (
		<ABInspectorGroups
			attributes={ attributes }
			setAttributes={ setAttributes }
			design={ DESIGN }
			leading={ leading }
		/>
	);
}

function CtaBox( { attributes } ) {
	const device = useDeviceType();
	const {
		arrangement,
		stackAt,
		actionsSide,
		stackedOrder,
		verticalAlign,
		hoverLift,
		linkUrl,
	} = attributes;
	const split = arrangement === 'split';
	const blockProps = useBlockProps( {
		className: [
			'ab-cta',
			split ? 'ab-cta--split' : 'ab-cta--centered',
			`ab-cta--valign-${ verticalAlign }`,
			split && actionsSide === 'start' && 'ab-cta--actions-start',
			split &&
				stackedOrder === 'actions-first' &&
				'ab-cta--actions-first',
			split && STACKED_ON[ stackAt ]?.includes( device ) && 'is-stacked',
			hoverLift > 0 && 'has-hover-lift',
		]
			.filter( Boolean )
			.join( ' ' ),
		style: {
			...getCtaVars( attributes, device ),
			...getSpacingStyle( attributes, device ),
		},
		'data-ab-link': linkUrl
			? __( 'Linked box', 'axiom-blocks' )
			: undefined,
	} );
	const innerBlocksProps = useInnerBlocksProps( blockProps, {
		allowedBlocks: ALLOWED,
		template: TEMPLATE,
		templateLock: false,
	} );
	return <div { ...innerBlocksProps } />;
}

function CtaEdit( props ) {
	if ( ! isBlockEnabled( 'cta' ) ) {
		return <DisabledBlockMessage blockName="Call to Action" />;
	}
	return (
		<>
			<CtaInspector { ...props } />
			<CtaBox { ...props } />
		</>
	);
}

export const Cta = {
	name: 'axiom-blocks/cta',
	settings: {
		title: __( 'Call to Action', 'axiom-blocks' ),
		description: __(
			'A call-to-action box with a message and buttons, centered or side by side. The whole box can be a link.',
			'axiom-blocks'
		),
		icon: <BlockIcon slug="cta" />,
		example: EXAMPLE,
		edit: CtaEdit,
		save: () => <InnerBlocks.Content />,
	},
};

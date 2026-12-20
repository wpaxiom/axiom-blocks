import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	useInnerBlocksProps,
	InnerBlocks,
} from '@wordpress/block-editor';
import { PanelBody } from '@wordpress/components';
import {
	ABRangeControl,
	ABSelectControl,
	ABToggleControl,
} from '../../components/ABControls';
import { ABInspectorGroups } from '../../components/ABInspectorGroups';
import { ABResponsive } from '../../components/ABResponsive';
import { IconControl } from '../../components/IconControl';
import {
	color,
	corners,
	edge,
	hoverLift,
	px,
} from '../../components/designParts';
import { getSpacingStyle } from '../../components/SpacingPanel';
import { styleVars } from '../../components/styleVars';
import { useDeviceType } from '../../components/responsive';
import { BlockIcon } from '../../blockIcons';
import {
	DisabledBlockMessage,
	isBlockEnabled,
} from '../../components/DisabledBlockMessage';
import VARS from './vars.json';

const event = ( date, title, text ) => [
	'axiom-blocks/timeline-item',
	{ date },
	[
		[
			'axiom-blocks/advanced-heading',
			{ headingText: title, tagName: 'h3' },
		],
		[ 'core/paragraph', { content: text } ],
	],
];

const TEMPLATE = [
	event(
		'2019',
		__( 'The first version', 'axiom-blocks' ),
		__( 'Describe what happened at this point.', 'axiom-blocks' )
	),
	event(
		'2022',
		__( 'A turning point', 'axiom-blocks' ),
		__(
			'Each event holds any blocks: text, images or buttons.',
			'axiom-blocks'
		)
	),
	event(
		__( 'Today', 'axiom-blocks' ),
		__( 'Where we are now', 'axiom-blocks' ),
		__(
			'Add, remove and reorder events like any other block.',
			'axiom-blocks'
		)
	),
];

/* Preview devices on which Alternate and Horizontal stack, per "Stack below". */
const STACKED_ON = {
	tablet: [ 'Tablet', 'Mobile' ],
	mobile: [ 'Mobile' ],
	never: [],
};

const options = ( pairs ) =>
	pairs.map( ( [ value, label ] ) => ( { value, label } ) );

/* Built from the attributes, so parts that are switched off are not listed. */
const design = ( a ) => {
	const marker = a.markerType !== 'none';
	return {
		block: 'tl',
		targets: [
			{
				noun: __( 'Card', 'axiom-blocks' ),
				states: [ 'hover' ],
				background: {
					full: true,
					prefix: 'card',
					statePrefix: { hover: 'cardHover' },
					fallback: '#ffffff',
				},
				border: edge( 'card', {
					stateBind: {},
					widthDefault: '1px',
					colorDefault: '#e5e7eb',
				} ),
				radius: corners( 'card', { defaults: '12px' } ),
				shadow: { bind: 'cardShadow' },
				padding: {
					type: 'cardPadding',
					responsive: true,
					defaults: '24px',
				},
				size: {
					bind: 'cardMaxWidth',
					label:
						a.layout === 'horizontal'
							? __( 'Width', 'axiom-blocks' )
							: __( 'Max width', 'axiom-blocks' ),
					responsive: true,
					defaultUnit: 'px',
				},
				ranges: [
					px( 'cardGap', __( 'Gap', 'axiom-blocks' ), 64, {
						default: 8,
					} ),
					hoverLift(),
				],
			},
			marker && {
				noun: __( 'Marker', 'axiom-blocks' ),
				states:
					a.lineFill && a.layout !== 'horizontal'
						? [ 'reached' ]
						: [],
				colors: [
					color(
						'markerColor',
						a.markerType === 'number'
							? __( 'Number', 'axiom-blocks' )
							: __( 'Icon', 'axiom-blocks' )
					),
				],
				background: { bind: 'markerBg', fallback: '#7c3aed' },
				typography: a.markerType === 'number' ? 'marker' : undefined,
				border: edge( 'marker' ),
				radius: corners( 'marker', { defaults: '999px', max: 999 } ),
				shadow: { bind: 'markerShadow' },
				ranges: [
					px( 'markerSize', __( 'Size', 'axiom-blocks' ), 96, {
						responsive: true,
						default: a.markerType === 'dot' ? 16 : 40,
					} ),
					a.markerType === 'icon' &&
						px(
							'markerIconSize',
							__( 'Icon size', 'axiom-blocks' ),
							64,
							{ default: 20 }
						),
				].filter( Boolean ),
			},
			{
				noun: __( 'Line', 'axiom-blocks' ),
				colors: [
					{
						...color( 'lineColor', __( 'Color', 'axiom-blocks' ) ),
						fallback: '#e5e7eb',
					},
					a.lineFill && {
						...color(
							'lineFillColor',
							__( 'Fill', 'axiom-blocks' )
						),
						fallback: '#7c3aed',
					},
				].filter( Boolean ),
				ranges: [
					px(
						'lineThickness',
						__( 'Thickness', 'axiom-blocks' ),
						12,
						{
							default: 2,
						}
					),
				],
			},
			{
				noun: __( 'Date', 'axiom-blocks' ),
				colors: [ { ...color( 'dateColor' ), fallback: '#6b7280' } ],
				background: { bind: 'dateBg' },
				typography: 'date',
				radius: corners( 'date' ),
				padding: { type: 'datePadding' },
			},
		].filter( Boolean ),
	};
};

function TimelineSettings( { attributes, setAttributes } ) {
	const a = attributes;
	const horizontal = a.layout === 'horizontal';
	const select = ( key, label, pairs, help ) => (
		<ABSelectControl
			label={ label }
			value={ a[ key ] }
			options={ options( pairs ) }
			onChange={ ( v ) => setAttributes( { [ key ]: v } ) }
			help={ help }
		/>
	);
	const toggle = ( key, label, help ) => (
		<ABToggleControl
			label={ label }
			help={ help }
			checked={ !! a[ key ] }
			onChange={ ( v ) => setAttributes( { [ key ]: v } ) }
		/>
	);

	return (
		<>
			<PanelBody title={ __( 'Layout', 'axiom-blocks' ) }>
				{ select( 'layout', __( 'Layout', 'axiom-blocks' ), [
					[ 'alternate', __( 'Alternate', 'axiom-blocks' ) ],
					[ 'start', __( 'Line at start', 'axiom-blocks' ) ],
					[ 'end', __( 'Line at end', 'axiom-blocks' ) ],
					[ 'horizontal', __( 'Horizontal', 'axiom-blocks' ) ],
				] ) }
				<ABResponsive
					{ ...{ attributes, setAttributes } }
					attrKey="gap"
				>
					{ ( { value, setValue, inherited } ) => (
						<ABRangeControl
							label={ __( 'Gap', 'axiom-blocks' ) }
							value={ parseInt(
								value || inherited || '32px',
								10
							) }
							min={ 0 }
							max={ 160 }
							unit="px"
							onChange={ ( v ) => setValue( `${ v ?? 0 }px` ) }
						/>
					) }
				</ABResponsive>
				{ ( a.layout === 'alternate' || horizontal ) &&
					select(
						'stackAt',
						__( 'Stack below', 'axiom-blocks' ),
						[
							[ 'tablet', __( 'Tablet', 'axiom-blocks' ) ],
							[ 'mobile', __( 'Mobile', 'axiom-blocks' ) ],
							[ 'never', __( 'Never', 'axiom-blocks' ) ],
						],
						__(
							'Below this size the events stack along a line at the start. Tablet is 780 px and narrower, which includes most phones.',
							'axiom-blocks'
						)
					) }
				{ ! horizontal && (
					<>
						{ select(
							'datePosition',
							__( 'Date', 'axiom-blocks' ),
							[
								[ 'card', __( 'In the card', 'axiom-blocks' ) ],
								[
									'opposite',
									__( 'Opposite side', 'axiom-blocks' ),
								],
							]
						) }
						{ select(
							'markerAlign',
							__( 'Marker position', 'axiom-blocks' ),
							[
								[ 'top', __( 'Top', 'axiom-blocks' ) ],
								[ 'center', __( 'Center', 'axiom-blocks' ) ],
								[ 'bottom', __( 'Bottom', 'axiom-blocks' ) ],
							]
						) }
					</>
				) }
				{ toggle( 'cardArrow', __( 'Card arrow', 'axiom-blocks' ) ) }
			</PanelBody>
			<PanelBody
				title={ __( 'Marker', 'axiom-blocks' ) }
				initialOpen={ false }
			>
				{ select( 'markerType', __( 'Show', 'axiom-blocks' ), [
					[ 'dot', __( 'Dot', 'axiom-blocks' ) ],
					[ 'icon', __( 'Icon', 'axiom-blocks' ) ],
					[ 'number', __( 'Number', 'axiom-blocks' ) ],
					[ 'none', __( 'None', 'axiom-blocks' ) ],
				] ) }
				{ a.markerType === 'icon' && (
					<IconControl
						value={ a.markerIcon }
						onChange={ ( v ) => setAttributes( { markerIcon: v } ) }
						fallback="check"
					/>
				) }
				{ a.markerType !== 'none' && (
					<p className="ab-ctrl__help">
						{ __(
							'Each event can override the marker with its own icon or image.',
							'axiom-blocks'
						) }
					</p>
				) }
			</PanelBody>
			<PanelBody
				title={ __( 'Line', 'axiom-blocks' ) }
				initialOpen={ false }
			>
				{ select( 'lineStyle', __( 'Style', 'axiom-blocks' ), [
					[ 'solid', __( 'Solid', 'axiom-blocks' ) ],
					[ 'dashed', __( 'Dashed', 'axiom-blocks' ) ],
					[ 'dotted', __( 'Dotted', 'axiom-blocks' ) ],
				] ) }
				{ ! horizontal &&
					toggle(
						'lineFill',
						__( 'Fill while scrolling', 'axiom-blocks' ),
						__(
							'The line fills as visitors scroll, and each marker switches to its Reached colors. Browsers without scroll animations, and visitors who prefer less motion, see the plain line.',
							'axiom-blocks'
						)
					) }
			</PanelBody>
		</>
	);
}

export function timelineClasses( a ) {
	const horizontal = a.layout === 'horizontal';
	return [
		'ab-tl',
		`ab-tl--${ a.layout }`,
		`ab-tl--m-${ a.markerType }`,
		! horizontal && `ab-tl--marker-${ a.markerAlign }`,
		! horizontal && a.datePosition === 'opposite' && 'ab-tl--date-opposite',
		( a.layout === 'alternate' || horizontal ) &&
			`ab-tl--stack-${ a.stackAt }`,
		a.cardArrow && 'ab-tl--arrow',
		a.lineFill && ! horizontal && 'ab-tl--fill',
		( parseInt( a.hoverLift, 10 ) || 0 ) > 0 && 'has-hover-lift',
	];
}

function TimelineList( { attributes } ) {
	const a = attributes;
	const device = useDeviceType();
	const lift = parseInt( a.hoverLift, 10 ) || 0;
	const stacks = a.layout === 'alternate' || a.layout === 'horizontal';
	const blockProps = useBlockProps( {
		className: [
			...timelineClasses( a ),
			stacks &&
				STACKED_ON[ a.stackAt ]?.includes( device ) &&
				'is-stacked',
		]
			.filter( Boolean )
			.join( ' ' ),
		style: {
			...styleVars( a, VARS, device ),
			'--ab-tl-lift': lift > 0 ? `-${ lift }px` : undefined,
			...getSpacingStyle( a, device ),
		},
	} );
	const innerBlocksProps = useInnerBlocksProps( blockProps, {
		allowedBlocks: [ 'axiom-blocks/timeline-item' ],
		template: TEMPLATE,
		templateLock: false,
		orientation: a.layout === 'horizontal' ? 'horizontal' : 'vertical',
		renderAppender: InnerBlocks.ButtonBlockAppender,
	} );
	return <ol { ...innerBlocksProps } />;
}

function TimelineEdit( props ) {
	if ( ! isBlockEnabled( 'timeline' ) ) {
		return <DisabledBlockMessage blockName="Timeline" />;
	}
	return (
		<>
			<ABInspectorGroups
				attributes={ props.attributes }
				setAttributes={ props.setAttributes }
				design={ design( props.attributes ) }
				leading={ <TimelineSettings { ...props } /> }
			/>
			<TimelineList { ...props } />
		</>
	);
}

export const Timeline = {
	name: 'axiom-blocks/timeline',
	settings: {
		title: __( 'Timeline', 'axiom-blocks' ),
		description: __(
			'Dated events along a line, vertical or horizontal. Each event holds any blocks.',
			'axiom-blocks'
		),
		icon: <BlockIcon slug="timeline" />,
		example: {
			innerBlocks: TEMPLATE.map( ( [ name, attributes, inner ] ) => ( {
				name,
				attributes,
				innerBlocks: inner.map( ( [ n, at ] ) => ( {
					name: n,
					attributes: at,
				} ) ),
			} ) ),
		},
		edit: TimelineEdit,
		save: () => <InnerBlocks.Content />,
	},
};

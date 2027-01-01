/**
 * A hex color with an optional alpha channel, framework-agnostic: #rrggbb is opaque and #rrggbbaa has an opacity below 1,
 * like the value of the block editor's color field and the PHP Convert::to_color() converter.
 */

/** A color split into its #rrggbb base, empty if the value has none, and its opacity from 0 to 1. */
export type SplitColor = { base: string; opacity: number };

/**
 * Splits a #rrggbb or #rrggbbaa color, or a #rgb or #rgba one, which is expanded, i.e. #f008 is #ff000088. A value with
 * no alpha channel is opaque.
 */
export function splitColor(value: string): SplitColor {
	const isShort = value.length === 4 || value.length === 5;
	const hex = isShort ? `#${[...value.slice(1)].map((digit) => digit + digit).join('')}` : value;
	const opacity = hex.length === 9 ? parseInt(hex.slice(7), 16) / 255 : 1;
	return { base: hex.length >= 7 ? hex.slice(0, 7) : '', opacity: Number.isNaN(opacity) ? 1 : opacity };
}

/**
 * Joins a #rrggbb base and an opacity from 0 to 1. A full opacity adds no alpha channel.
 */
export function joinColor(base: string, opacity: number): string {
	return opacity < 1
		? base +
				Math.round(opacity * 255)
					.toString(16)
					.padStart(2, '0')
		: base;
}

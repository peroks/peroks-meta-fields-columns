/**
 * Focal point parsing, framework-agnostic — mirrors the PHP
 * Convert::to_focalpoint() converter. x and y are fractions of the media
 * width and height, i.e. { x: 0.5, y: 0.5 } is the center.
 */

/**
 * Internal dependencies
 */
import { toNumber } from './to-number';

/** A focal point, i.e. the value of the core FocalPointPicker. */
export type FocalPoint = { x: number; y: number };

const FOCALPOINT_PRECISION = 2;

/** The focal point a new media starts with, and the picker shows when nothing is stored or it can't be parsed. */
export const CENTER: FocalPoint = { x: 0.5, y: 0.5 };

/**
 * Parses a stored focal point in any format into the core FocalPointPicker value,
 * or null if the value is empty or can't be parsed.
 *
 * Supported formats are an object with x and y (any other object or array by its values), an
 * [ x, y ] array, an "x,y" string and a CSS position string like "50% 25%", whatever the
 * sanitize callback stored.
 */
export function parseFocalpoint(value: unknown): FocalPoint | null {
	let parts: unknown[] = [];

	if (value && typeof value === 'object') {
		const record = value as Record<string, unknown>;
		parts = 'x' in record ? [record.x, record.y] : Object.values(record);
	} else if (typeof value === 'string') {
		parts = value.trim().split(/[\s,]+/);
	}

	const [x, y] = parts.map(toFraction);

	if (parts.length !== 2 || x === null || y === null) {
		return null;
	}

	return { x, y };
}

/**
 * Converts a fraction (0.25) or percentage ("25%") to a clamped fraction, or null if it can't be parsed.
 */
function toFraction(part: unknown): number | null {
	let text = String(part ?? '').trim();
	let factor = 1;

	if (text.endsWith('%')) {
		text = text.slice(0, -1);
		factor = 100;
	}

	const number = toNumber(text) / factor;

	if (!Number.isFinite(number)) {
		return null;
	}

	return round(clamp(number));
}

function clamp(value: number): number {
	return Math.max(0, Math.min(1, value));
}

function round(value: number): number {
	const factor = 10 ** FOCALPOINT_PRECISION;
	return Math.round(value * factor) / factor;
}

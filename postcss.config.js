/**
 * External dependencies
 */
const autoprefixer = require('autoprefixer');
const cssnano = require('cssnano');
const postcssImport = require('postcss-import');
const postcssNesting = require('postcss-nesting');
const postcssUrl = require('postcss-url');

module.exports = (ctx) => {
	const config = {
		plugins: [
			// Order matters: postcss-import has to run first, postcss-url inlines the images of the imported CSS.
			postcssImport,
			postcssUrl({ url: 'inline', encodeType: 'base64' }),
			postcssNesting,
			autoprefixer,
		],
	};

	if (ctx.env === 'production') {
		config.plugins.push(cssnano());
	}

	return config;
};

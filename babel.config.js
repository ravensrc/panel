module.exports = (api) => ({
    plugins: ['babel-plugin-macros', 'babel-plugin-styled-components'],
    presets: api.env('test')
        ? [
              '@babel/preset-typescript',
              ['@babel/preset-react', { runtime: 'automatic' }],
              ['@babel/preset-env', { targets: { node: 'current' } }],
          ]
        : ['@babel/preset-typescript'],
});

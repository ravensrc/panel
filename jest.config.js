module.exports = {
    moduleNameMapper: {
        '\\.(jpe?g|png|gif|svg)$': '<rootDir>/resources/scripts/__mocks__/file.ts',
        '\\.(s?css|less)$': 'identity-obj-proxy',
        '^@/(.*)$': '<rootDir>/resources/scripts/$1',
        '^@definitions/(.*)$': '<rootDir>/resources/scripts/api/definitions/$1',
        '^@feature/(.*)$': '<rootDir>/resources/scripts/components/server/features/$1',
    },
    setupFilesAfterEnv: ['<rootDir>/resources/scripts/setup-tests.ts'],
    transform: { '^.+\\.[tj]sx?$': 'babel-jest' },
};

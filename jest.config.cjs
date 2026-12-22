/** @type {import('jest').Config} */
module.exports = {
    testEnvironment: 'jsdom',
    roots: ['<rootDir>/tests/js'],
    testMatch: ['**/*.test.{js,jsx}'],
    setupFilesAfterEnv: ['<rootDir>/tests/js/setupTests.js'],
    transform: {
        '^.+\\.[jt]sx?$': 'babel-jest',
    },
    moduleNameMapper: {
        '\\.(css|less|scss|sass)$': '<rootDir>/tests/js/__mocks__/styleMock.js',
        '\\.(png|jpe?g|gif|webp|avif|svg)$': '<rootDir>/tests/js/__mocks__/fileMock.js',
    },
    collectCoverageFrom: [
        'resources/js/features/hak-akses/access-rules.js',
        'resources/js/features/hak-akses/AksesDialog.jsx',
        'resources/js/lib/format.js',
        'resources/js/lib/theme.js',
        'resources/js/config/navigation.js',
    ],
    coverageDirectory: 'storage/jest-coverage',
};

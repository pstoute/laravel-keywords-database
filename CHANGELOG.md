# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.0.1] - 2025-02-03

### Added
- Added `composer test` script for running tests

### Fixed
- Fixed cache prefix fallback inconsistency in SharedKeyword model to match config default (`keyword:`)

## [1.0.0] - 2025-02-03

### Added
- Initial release
- Core models: SharedKeyword, KeywordHistory, SerpResult, SerpLocation, SerpCountry, SerpDomain, SerpLanguage, KeywordLocationMetrics, KeywordResearchSession, KeywordResearchResult
- Database migrations for all tables
- DatabaseConnectionHelper with retry logic
- SharedKeywordService for common operations
- Artisan commands: keywords-db:migrate, keywords-db:status, keywords-db:stats, keywords-db:cleanup-expired
- Configuration file with environment variable support
- Comprehensive documentation

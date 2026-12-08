# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.1.0] - 2026-12-08

### Added

- Polish tax and social security deadlines: `taxDeadlines()` for a month and `nextTaxDeadline()`, returning
  `TaxDeadline` objects with the date moved past Saturdays, Sundays and public holidays (art. 12 § 5 of the Tax
  Ordinance), the statutory date, the legal basis and the settlement period. Covered: ZUS contributions by kind of
  payer, JPK_V7M and JPK_V7K with VAT payment, PIT withheld by payers, PIT and CIT advances, PIT-11, PIT-4R,
  PIT-8AR, IFT-1R, annual PIT returns (PIT-36, PIT-36L, PIT-37, PIT-38, PIT-28), CIT-8 and IFT-2R, with a CIT tax
  year other than the calendar year.
- `nextPolishTaxDeadline()` Carbon macro.

## [1.0.0] - 2026-11-04

### Added

- Initial release.

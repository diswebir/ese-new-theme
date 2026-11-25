"""
Suite registry aggregating Tiers 1-4 (40 + 40 + 10 + 5 = 95 tests).
"""

from __future__ import annotations

from typing import List

from assertions import TestCase
from suites import tier1_features, tier2_boundaries, tier3_pairwise, tier4_journeys


def get_all_tests() -> List[TestCase]:
    tests: List[TestCase] = []
    tests.extend(tier1_features.get_tests())
    tests.extend(tier2_boundaries.get_tests())
    tests.extend(tier3_pairwise.get_tests())
    tests.extend(tier4_journeys.get_tests())
    return tests

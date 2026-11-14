#!/usr/bin/env bash
set -e
echo "=== RUNNING END-TO-END SUITE FOR ALL 8 PHASES ==="
bash temp/phase-01-core-and-assets/run-01-tests.sh || exit 1
bash temp/phase-02-custom-admin-dashboard/run-02-tests.sh || exit 1
bash temp/phase-03-cpt-and-legacy-meta/run-03-tests.sh || exit 1
bash temp/phase-04-header-footer-navigation/run-04-tests.sh || exit 1
bash temp/phase-05-homepage-and-sections/run-05-tests.sh || exit 1
bash temp/phase-06-woocommerce-and-products/run-06-tests.sh || exit 1
bash temp/phase-07-projects-blog-and-pages/run-07-tests.sh || exit 1
bash temp/phase-08-ajax-filters-and-audit/run-08-tests.sh || exit 1
echo "=== ALL PHASES PASSED 100% SUCCESSFULLY! READY FOR PRODUCTION ==="

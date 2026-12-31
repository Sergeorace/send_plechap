import 'package:material_ui/material_ui.dart';
import 'package:flutter/services.dart';

import 'package:material_ui/material_ui.dart';

import 'plechap_colors.dart';
import 'plechap_sample_data.dart';
import 'widgets/category_strip.dart';
import 'widgets/plechap_header.dart';
import 'widgets/plechap_search_bar.dart';
import 'widgets/floating_nav_bar.dart';
import 'widgets/promo_carousel.dart';
import 'widgets/quick_filters.dart';
import 'widgets/venue_section.dart';

class PlechapHomeScreen extends StatefulWidget {
  const PlechapHomeScreen({super.key});

  @override
  State<PlechapHomeScreen> createState() => _PlechapHomeScreenState();
}

class _PlechapHomeScreenState extends State<PlechapHomeScreen> {
  PlechapSection _mode = PlechapSection.produits;
  int _category = 0;
  int _tab = 0;

  @override
  Widget build(BuildContext context) {
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: SystemUiOverlayStyle.light.copyWith(
        statusBarColor: Colors.transparent,
        systemNavigationBarColor: PlechapColors.background,
      ),
      child: Scaffold(
        backgroundColor: PlechapColors.background,
        body: Stack(
          children: [
            SafeArea(
              bottom: false,
              child: ListView(
                padding: const EdgeInsets.only(top: 12, bottom: 130),
                children: [
                  const Padding(
                    padding: EdgeInsets.symmetric(horizontal: 20),
                    child: PlechapHeader(
                      brand: 'Pléchap',
                      title: 'Livrer à · Tokoin, Lomé',
                    ),
                  ),
                  const SizedBox(height: 16),
                  Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 20),
                    child: PlechapSearchBar(
                      mode: _mode,
                      onModeChanged: (m) => setState(() => _mode = m),
                    ),
                  ),
                  const SizedBox(height: 18),
                  CategoryStrip(
                    categories: plechapCategories,
                    selectedIndex: _category,
                    onSelected: (i) => setState(() => _category = i),
                  ),
                  const SizedBox(height: 8),
                  QuickFilters(filters: plechapFilters),
                  const SizedBox(height: 22),
                  PromoCarousel(promos: plechapPromos),
                  const SizedBox(height: 26),
                  VenueSection(
                    title: 'Boutiques près de vous',
                    trailing: 'Lomé',
                    venues: plechapFastest,
                  ),
                  const SizedBox(height: 18),
                  VenueSection(
                    title: 'Les mieux notées',
                    trailing: '★ 4,5 et plus',
                    venues: plechapTopRated,
                  ),
                ],
              ),
            ),
            Align(
              alignment: Alignment.bottomCenter,
              child: SafeArea(
                top: false,
                child: FloatingNavBar(
                  items: plechapNavItems,
                  currentIndex: _tab,
                  onTap: (i) => setState(() => _tab = i),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
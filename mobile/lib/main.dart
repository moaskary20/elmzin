import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_localizations/flutter_localizations.dart';

import 'config/app_brand.dart';
import 'data/account_store.dart';
import 'screens/splash_screen.dart';
import 'theme/app_colors.dart';
import 'theme/system_bars.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  SystemChrome.setEnabledSystemUIMode(SystemUiMode.edgeToEdge);
  SystemChrome.setSystemUIOverlayStyle(SystemBars.overlay());
  runApp(const MuzayenApp());
}

class MuzayenApp extends StatefulWidget {
  const MuzayenApp({super.key});

  @override
  State<MuzayenApp> createState() => _MuzayenAppState();
}

class _MuzayenAppState extends State<MuzayenApp> {
  var _dark = AccountStore.instance.darkMode;
  var _locale = AccountStore.normalizeLocale(AccountStore.instance.locale);

  @override
  void initState() {
    super.initState();
    AccountStore.instance.addListener(_onAccount);
  }

  @override
  void dispose() {
    AccountStore.instance.removeListener(_onAccount);
    super.dispose();
  }

  /// Brand colors / locale are read during build, so a change rebuilds every
  /// screen in place without losing navigation or form state.
  void _onAccount() {
    final dark = AccountStore.instance.darkMode;
    final locale = AccountStore.normalizeLocale(AccountStore.instance.locale);
    final changed = dark != _dark || locale != _locale;
    if (!changed) return;
    _dark = dark;
    _locale = locale;
    setState(() {});
    void rebuild(Element element) {
      element.markNeedsBuild();
      element.visitChildren(rebuild);
    }

    (context as Element).visitChildren(rebuild);
  }

  @override
  Widget build(BuildContext context) {
    final locale = Locale(_locale);
    return MaterialApp(
      title: AppBrand.name,
      debugShowCheckedModeBanner: false,
      locale: locale,
      supportedLocales: const [Locale('ar'), Locale('en')],
      // Without Global* delegates, locale: ar leaves MaterialLocalizations
      // missing — BackButton / tooltips then blank the salon screen on Android.
      localizationsDelegates: const [
        GlobalMaterialLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
      ],
      theme: ThemeData(
        useMaterial3: true,
        brightness: _dark ? Brightness.dark : Brightness.light,
        fontFamily: 'Cairo',
        scaffoldBackgroundColor: AppColors.black,
        colorScheme: _dark
            ? ColorScheme.dark(
                primary: AppColors.gold,
                onPrimary: AppColors.ink,
                surface: AppColors.panel,
                onSurface: AppColors.gold,
              )
            : ColorScheme.light(
                primary: AppColors.gold,
                onPrimary: AppColors.ink,
                surface: AppColors.panel,
                onSurface: AppColors.ink,
              ),
      ),
      home: const SplashScreen(),
      builder: (context, child) {
        return Directionality(
          textDirection: _locale == 'en'
              ? TextDirection.ltr
              : TextDirection.rtl,
          child: child ?? const SizedBox.shrink(),
        );
      },
    );
  }
}

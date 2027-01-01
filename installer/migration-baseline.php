<?php

declare(strict_types=1);

return array (
  'core' =>
  array (
    '20260614_module_manager.sql' => '383038f0e160d020593d9f21194d72b8756f2a549da9c6b5007d50105c58d16a',
    '20260615_module_lifecycle.sql' => '061db2b82550b83f88080680cc7f7d89f64f3fbc7d9ef20b1e0fdd948af9ac88',
    '20260615_system_settings.sql' => 'c24f36c148ce8aaec81114bd5d4f4fcc85bf205360db8b85d00e89ba7bee8824',
    '20260616_audit_archive.sql' => 'e817676e01f98aac047a3bde5b69b78b40a2270486b9a5d479ee1120a9d7841f',
    '20260617_system_settings_text.sql' => 'f06b0fa4cc132fd24c3861f028c11d284468ef6f9d5600a7fd7a26acf132b42b',
    '20260624_econizer_module_identity.sql' => 'e6c0ffafdfa67b175870582c59c38e87cf2d7b60e5861fb33da49ed8950e7160',
    '20260819_platform_api_audit_tenant.sql' => '970846b3b72cb7f0a498b1c45e8d62ece97222456428cd741bcc8f72798b7f2d',
  ),
  'modules' =>
  array (
    'articles' =>
    array (
      '20260614_content_formats.sql' => '8cf217a562250822b679c74f9c79131b944fab5951e9ae2245f0f2dd9ccbe8c9',
      '20261120_article_statistics.sql' => '4cb5829f14b04c8d610939dc69baeb6d8fc9b38440ff7713330a4bdaa371b735',
      '20261121_article_catalog.sql' => '67867575bc1b9391bbc6d06ed8f74013b740c0c84c5478fe0cfd7bb2da534065',
      '20261121_article_categories.sql' => 'd5bf5655adcd98c127d166fbdc338820c8aca0eb86dcb9d7b6b26c5d717794b1',
      '20261121_article_statuses.sql' => 'e2834223f976713bb793eee2e9b955bd950aebb35570c7f0fd0b26b1b418bd3f',
      '20261121_recover_empty_article_status.sql' => 'e5fd55988f1bf0fa51e8a57f3b13bf708a5c8cb83d54a15f22bf2a807e515283',
      '20261224_article_category_style.sql' => '0f0920b2c64504a5640106be066a88c18f90493492a3455dd7f81e2df5a55652',
      '20261224_article_series.sql' => '9771103b89c3ec5c8a9e194ef0b2846cb66716f6b370c3b5731dd599c51a2110',
      '20261224_article_summary.sql' => '72c4a23761da84ca3f998fd10da22dcb76ecebbc56b10e9274708d0e8925f59e',
    ),
    'core_auth' =>
    array (
      '20260615_roles_and_user_approval.sql' => 'c4a2022af25a7d3febe63e8e97069f3357be1e51e0fc5cf14d1322780aa8a18b',
      '20260615_system_logs_permission.sql' => 'dbd7adf01c4feb09d884d2e4484294409679aec402bb1a19b53eca786a507e3b',
      '20260617_database_view_permission.sql' => 'ee56a79d852e9ba52bbc0e07c81c59d4c791f8b2383cd083fa6779cf16abc386',
      '20260620_owner_and_operational_roles.sql' => '2046f785565f34d95263a7bb6890577fcf647308a57cabf03328197c408a05c5',
      '20260728_active_sessions.sql' => '6982e0b2f937e694a31ed5a2444591ff2ab0fce29e75606fda6211c890397761',
      '20260801_self_service_registration.sql' => '73daf5dc84f5210ded23362625f43179bdd0a993d852fdea9f0b210e53b0e5e2',
      '20261109_user_session_version.sql' => '4ef9f436487e54f4bdc911cc7850b5e4d352f530174c92f99f070b7ea02ebaca',
      '20261117_remember_login.sql' => 'ea4e3c17d4dc7ee02d652f6da434074c44f390bf2c49dc1294e953066c54ce64',
      '20261127_restore_article_permissions.sql' => '0f95e7207417d5862a26aecb91eeb3f8ffb175719d68440e10fd499401524862',
      '20261228_remember_identity_confirmation.sql' => 'e56fab7c10d63f5a7106194df190144f41cd75857384f03bb649c5c0809eeeb4',
    ),
    'core_auth_policy_extension' =>
    array (
    ),
    'core_pages' =>
    array (
      '20260613_homepage_section_items.sql' => '0d35bb2368e2532ac66380dea381a1c29fa9a61edb58664c91bb8ed3191a8a0c',
      '20260613_homepage_sections.sql' => '2d584a5e4bfba0da55de72c7803cd5f50a9ee7e541270ac8a0fd946f4f61f9d6',
      '20260614_contact_layout.sql' => '15d076e1115f5a9dbb8c958299ffed3664fb2a3c3067f63b63759c3a0abc1666',
      '20260614_content_formats.sql' => '1f79e000c51ed00d245ead8c1f00e771fa1fc980cd80cb3759e065c546ad2184',
      '20260614_page_documents.sql' => '6b42024dd987a4059dfd9645e59aa4580a8acee5bfa5f1c8bab17ea372fb774b',
      '20260614_page_eyebrow.sql' => '90920d51405f7417dd40cdfe31f1e65b3312bba5d182e022b6732b89a70975ba',
      '20260621_homepage_hero_acrostic.sql' => '659e8617d07d730a03588d4b7c4df24209c987438800bd36196e7ccc3e254464',
      '20260621_miniportal_project_page.sql' => '88b0985bcfe3c0d80d817b3b95683da122bd445b86d7a9bae7ae79372f8fc95e',
      '20260624_econizer_rebrand.sql' => 'd481dca4fa2ea725faad88e3984b8815f73a5196c802243f4f5a11781fb1326d',
      '20260629_public_english_defaults.sql' => 'cacb178ae8e7b5b01e7cd1a445c9c18b05e84d52832fe6dc2536f357716279de',
      '20260705_miniportal_legal_pages.sql' => '42d726f028ba4857516e2b3feeefaba4986d32b78825d7595a120aa131c1b53a',
      '20260715_homepage_multiple_buttons.sql' => 'f932d4fe79f832afb001b975e2780ac1e6ee5404e5f68facb2a6639f61640836',
      '20260730_privacy_and_cookie_information.sql' => '1d9b1b53d0d036beaad83dcb3dba4d3beb54257f43ff08d66bef34cf356364f2',
      '20260730_zz_cookie_consent_categories.sql' => '6da1e0af791c4cec989e7684ef1518440c90ff009d916dd79f7b7c5da7e9efc4',
      '20260801_ensure_registration_legal_pages.sql' => '2bf1f8f42cb0dcbdba44e9b9e572b57fbd0a8bb3b1e3432401144677f6685973',
      '20261025_homepage_technologies.sql' => '49ee7d5e48633b50b40649fc53e59e62a9f0df9829c8e258b664878aaaed8ce3',
      '20261108_contact_people.sql' => '34db9eed18282c4e4a7dd128e84202c9a1949867cc950d4f39aa2e60650ac50a',
    ),
    'file_library' =>
    array (
    ),
    'system_admin' =>
    array (
    ),
    'team' =>
    array (
      '20260704_rich_public_profiles.sql' => '5fcd818a3275340d8ae5e8a528f207bc5f69c499c75e02df037fafc8a0afeaf4',
      '20261018_staff_roster.sql' => 'e23fe88aaafc81513e0a92711c43e9127a7d24c71e36c1a52b072841e8815810',
    ),
    'user_profile' =>
    array (
    ),
    'widgets' =>
    array (
      '20260629_widget_content_format.sql' => '959b991fe2b6ee3ae79637311d3b9c771ba830bf359ed0318af39e1b49bebeab',
      '20260629_widget_uptime_type.sql' => '9b27ece582c90a5541717a05937a8b33e9e816a6742013b4cf50db4be501527d',
      '20260710_terminal_english_copy.sql' => 'c462a2a92fcf168aaec701aff3a90a42a5a09801b907925428dbdc42e5eb37de',
      '20260710_widget_definitions.sql' => '46240906ad20bd6fd176ecb912382340387aa1aa0017610f6ab9f6817e608848',
    ),
  ),
);

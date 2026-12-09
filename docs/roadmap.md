---
title: Roadmap
layout: page
exclude_from_sidebar: true
lastUpdated: December 2026
releases:
  - version: MPM v1.0
    title: Stability and Off-Grid Readiness
    target: Q4 2026
    description: A stable, production-ready MPM for off-grid operators, dependable for both existing operators and new adopters.
    milestones:
      - id: transaction-abstraction
        title: Transaction Abstraction Revamp
        description: A rebuilt transaction layer that makes adding payment providers simpler and more flexible.
        status: completed
        category: Core
        github:
          issue: 1243

      - id: rbac
        title: Role-Based Access Control (RBAC)
        description: Roles and access categories, enforced in the web UI and the mobile API.
        status: completed
        category: Security
        features:
          - title: Role definitions and access categories
          - title: Web UI integration
          - title: Mobile API integration
        github:
          issue: 233

      - id: shs-integration
        title: Full SHS Integration - v1
        description: Solar Home System support in the mobile apps and a site abstraction that is less tied to mini-grids.
        status: completed
        category: SHS
        features:
          - title: Extended mobile app functionality
          - title: Improved mini-grid abstraction layers
        github:
          issue: 1343

      - id: payment-vodacom
        title: Vodacom M-Pesa (Mozambique) - OpenAPI USSD Push
        description: MPM-initiated M-Pesa payments in Mozambique through Vodacom's OpenAPI.
        status: completed
        category: Payments
        features:
          - title: MPM-initiated C2B transactions using Vodacom's OpenAPI protocol
        github:
          issue: 1458

      - id: payment-paystack
        title: Paystack (Nigeria)
        description: Payment gateway integration with Paystack for operators in Nigeria.
        status: completed
        category: Payments
        github:
          issue: 176

      - id: payment-sms-parser
        title: Transaction SMS Parser Proof-of-Concept
        description: Create MPM transactions by parsing payment confirmation SMS received on a phone running an SMS gateway.
        status: completed
        category: Payments
        github:
          issue: 1345

      - id: sms-gateway
        title: SMS Gateway Support
        description: Send SMS through an operator-controlled phone gateway instead of an external provider.
        status: completed
        category: Communications
        github:
          issue: 1104

      - id: branding-update
        title: Updated MPM Branding
        description: Unified MPM branding in place of legacy Inensus references.
        status: completed
        category: UX
        features:
          - title: Remove legacy Inensus references
          - title: Apply EnAccess branding
        github:
          issue: 213

      - id: prospect-integration
        title: Prospect Platform Integration
        description: Data exchange with the Prospect platform.
        status: completed
        category: Integrations
        github:
          issue: 804

      - id: rest-api
        title: REST API for Import/Export
        description: REST API endpoints for importing and exporting data.
        status: completed
        category: API
        github:
          issue: 494

      - id: manufacturer-plugins-v1
        title: MPM v1.0 Manufacturer Plugins
        description: Manufacturer integrations targeted for the MPM v1.0 release.
        status: completed
        category: Integrations
        github:
          issue: 1344
        features:
          - title: Spark SHS (https://sparkenergy.io/)
          - title: Improve SunKing SHS plugin usability
          - title: Fix SteamaCo Meter plugin

      - id: platform-stability
        title: Platform Stability and Core Refactoring
        description: Engineering best practices that keep MPM stable and maintainable.
        status: completed
        category: Core
        github:
          issue: 1420
        features:
          - title: Automated test suite
          - title: Backend refactors

  - version: MPM v1.1
    title: Broader Use and Ecosystem Growth
    target: Early 2027
    description: Cover more operator use cases, broaden device and payment integrations, and make MPM easier to extend.
    milestones:
      - id: shs-integration-v1.1
        title: Full SHS Integration - v1.1
        description: A dedicated Solar Home System dashboard and a site abstraction that is no longer tied to mini-grids.
        status: in-progress
        category: SHS
        features:
          - title: Solar Home System (SHS) dashboard
          - title: Rename the `MiniGrid` abstraction to `Site` throughout the code base and docs
        github:
          issue: 1343

      - id: shs-zimpertec
        title: Zimpertec SHS
        description: Plugin for Zimpertec Solar Home Systems (https://www.zimpertec.com/).
        status: planned
        category: Devices
        github:
          issue: 1411

      - id: plugin-system
        title: Plugin System Re-architecture
        description: Make plugins easier to build and maintain with a simpler, better isolated plugin architecture.
        status: in-progress
        category: Architecture
        features:
          - title: Plugin starter maintained inside the MPM repository
          - title: Better plugin isolation
          - title: Hot-reload support
        github:
          issue: 1052

      - id: sts
        title: Generic STS Meter Tokens
        description: Generate STS tokens natively, for meters without a manufacturer cloud API.
        status: completed
        category: Devices
        github:
          issue: 1735
          pr: 1763

      - id: vending-decoupling
        title: Vending Decoupled from Manufacturers
        description: Generate and deliver tokens independently of a manufacturer's cloud API.
        status: completed
        category: Devices
        github:
          issue: 1754
          pr: 1757

      - id: adhoc-device-control
        title: Ad-hoc Device Control
        description: Generate tokens for a device on demand, outside of a regular payment.
        status: completed
        category: Devices
        features:
          - title: Unlock and reset tokens
          - title: Credit top-up tokens
          - title: Token types offered per device capability
        github:
          issue: 1608
          pr: 1655

      - id: meter-buyi
        title: BuYi Meters
        description: Plugin for BuYi STS keypad meters.
        status: completed
        category: Devices
        github:
          issue: 1787
          pr: 1788

      - id: meter-calin-v2
        title: Calin Meters (API V2)
        description: Plugin for Calin's API V2, including AMR smart meters.
        status: completed
        category: Devices
        github:
          issue: 1726
          pr: 1781

      - id: meter-calin-legacy
        title: Calin Meters (Legacy Token API)
        description: Revamped plugin for Calin meters on the legacy token API.
        status: completed
        category: Devices
        github:
          issue: 1724
          pr: 1732

      - id: meter-spark
        title: Spark Meters
        description: Revived and refactored Spark Meter plugin.
        status: completed
        category: Devices
        github:
          issue: 1638
          pr: 1682

      - id: open-paygo
        title: OpenPAYGO Device Integration
        description: Native token generation and device registration for OpenPAYGO-compatible devices.
        status: in-progress
        category: Devices
        github:
          issue: 1705
          pr: 1717

      - id: payment-pesapal
        title: PesaPal (Uganda)
        description: Payment gateway integration with PesaPal for operators in Uganda.
        status: completed
        category: Payments
        github:
          pr: 1481

      - id: payment-safaricom
        title: Safaricom M-Pesa (Kenya)
        description: M-Pesa payments through Safaricom for operators in Kenya.
        status: completed
        category: Payments
        github:
          issue: 696
          pr: 1531

      - id: payment-airtel
        title: Airtel Money (Tanzania, Uganda)
        description: Airtel Money payments for operators in Tanzania and Uganda.
        status: completed
        category: Payments
        github:
          issue: 1775
          pr: 1780

      - id: payment-flutterwave
        title: Flutterwave
        description: Payment gateway integration with Flutterwave.
        status: completed
        category: Payments
        github:
          issue: 1603
          pr: 1626

      - id: agent-initiated-payments
        title: Agent-Initiated Payments
        description: Agents start a payment on behalf of a customer from the agent app, for example through a Vodacom USSD push.
        status: completed
        category: Payments
        github:
          issue: 1610
          pr: 1654

      - id: external-transactions-api
        title: External Transactions API
        description: Third parties, such as a USSD app run by a partner, can register payments in MPM.
        status: completed
        category: Payments
        github:
          issue: 1609
          pr: 1656

      - id: backend-refactor
        title: Backend Refactoring
        description: Improve scalability and code quality of the backend.
        status: planned
        category: Architecture
        github:
          issue: 1283

      - id: cloud-status
        title: Cloud Service Status Tracker
        description: A public status page showing the availability of MPM Cloud services.
        status: planned
        category: DevOps
        github:
          issue: 1284

      - id: docs-revamp
        title: Documentation Overhaul
        description: Rewritten usage and onboarding guides for developers and operators.
        status: planned
        category: Docs
        github:
          issue: 210

      - id: operator-dashboard
        title: Operator Dashboard
        description: Analytics across all sites for operators who manage more than one.
        status: completed
        category: Analytics
        github:
          pr: 1675

  - version: MPM v1.2
    title: Modern Frontend and Flexible Billing
    target: Late 2027
    description: Move the frontend to Vue 3 and support more tariff and metering models.
    milestones:
      - id: vue3-migration
        title: Vue 3 Migration
        description: Upgrade the frontend from Vue 2, which is end of life, to Vue 3.
        status: planned
        category: Frontend
        features:
          - title: Vue 3 Composition API
          - title: UI overhaul with a modern, intuitive design
        github:
          issue: 115

      - id: token-sheets
        title: Generic Token Sheet Operations
        description: Use the token sheets some SHS manufacturers ship with their devices, for devices without a token API.
        status: planned
        category: Devices
        github:
          issue: 1412

      - id: tou-pricing
        title: Time-of-Use (ToU) Pricing
        description: Tariffs that change with the time of day.
        status: planned
        category: Billing

      - id: energy-monitoring
        title: Energy Monitoring
        description: Native or third-party integrations for monitoring energy generation and consumption.
        status: exploring
        category: Monitoring
        github:
          issue: 1594

      - id: post-paid
        title: Post-Paid Metering
        description: Monthly billing for customers on post-paid meters.
        status: exploring
        category: Metering
        github:
          issue: 1595

  - version: MPM v2.0
    title: Scaling for the Future
    target: "2028"
    description: Evolve MPM into a platform for large-scale operations, from off-grid operators to energy manufacturers.
    milestones:
      - id: plugin-isolation
        title: Tenant-level Plugin Isolation
        description: Let each tenant opt in or out of individual plugins.
        status: exploring
        category: Multi-tenancy

      - id: inventory-mgmt
        title: Inventory & Deployment Management
        description: Track stock and manage device deployments, including stock held by agents.
        status: exploring
        category: Operations
        github:
          issue: 234

      - id: multi-operator
        title: Multi-Operator Environments
        description: Large-scale deployments that serve several operators with isolated data.
        status: exploring
        category: Enterprise
---

<script setup>
import Roadmap from '@theme/components/Roadmap.vue'
</script>

<Roadmap />

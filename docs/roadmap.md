---
title: Roadmap
layout: page
exclude_from_sidebar: true
lastUpdated: December 2026
releases:
  - version: MPM v1.1
    title: Broader Use and Ecosystem Growth
    target: Early 2027
    description: Expand MPM's coverage for diverse use cases, improve developer experience, and strengthen integration options.
    milestones:
      - id: shs-integration-v1.1
        title: Full SHS Integration - v1.1
        description: Dedicated Solar Home System insights dashboard and a fully generalised mini-grid abstraction.
        status: planned
        category: SHS
        features:
          - title: Implement Solar Home System (SHS) Dashboard
          - title: Fully rename MiniGrid abstraction
        github:
          issue: 1343

      - id: manufacturer-plugins-v1.1
        title: MPMv1.1 Manufacturer Plugins
        description: All manufacturer integrations which are targeted for the MPMv1.1 release.
        status: planned
        category: Integrations
        github:
          issue: 1413
        features:
          - title: Zimpertec SHS (https://www.zimpertec.com/)
          - title: Support for generic token sheet operations

      - id: plugin-system
        title: Plugin System Re-architecture
        description: Easier plugin development and maintenance with a revamped plugin architecture.
        status: exploring
        category: Architecture
        features:
          - title: Simplified plugin development
          - title: Better plugin isolation
          - title: Hot-reload support

      - id: sts
        title: Generic STS Meter Token support
        description: Support for generating STS tokens natively.
        status: completed
        category: Devices
        github:
          issue: 1735
          pr: 1763

      - id: open-paygo
        title: Open PayGo Device Integration
        description: Native support for Open PayGo standard devices.
        status: planned
        category: Devices

      - id: payment-pesapal
        title: PesaPal (Uganda)
        description: Payment gateway integration for PesaPal to support Ugandan operations.
        status: completed
        category: Payments
        github:
          pr: 1481

      - id: payment-safaricom
        title: Safaricom (Kenya)
        description: M-Pesa integration through Safaricom for Kenyan market support.
        status: completed
        category: Payments
        github:
          issue: 696
          pr: 1531

      - id: backend-refactor
        title: Backend Refactoring
        description: Scalability improvements and code quality enhancements.
        status: planned
        category: Architecture

      - id: cloud-status
        title: Cloud Service Status Tracker
        description: Real-time status and availability monitoring for cloud services.
        status: planned
        category: DevOps

      - id: docs-revamp
        title: Documentation Overhaul
        description: Revamped usage and onboarding guides for better developer and operator experience.
        status: planned
        category: Docs

      - id: operator-dashboard
        title: Operator Dashboard
        description: Advanced analytics interface designed for operators managing multiple sites.
        status: completed
        category: Analytics
        github:
          pr: 1675

  - version: MPM v1.2
    title: Broader Use and Ecosystem Growth
    target: Late 2027
    milestones:
      - id: vue3-migration
        title: Vue 3 Migration
        description: Frontend upgrade from Vue 2 to Vue 3 for modern development patterns.
        status: planned
        category: Frontend
        features:
          - title: Vue 3 Composition API
          - title: UI overhaul
          - title: Modern, intuitive design

      - id: tou-pricing
        title: Time-of-Use (ToU) Pricing
        description: Dynamic pricing support based on time of use for flexible tariff structures.
        status: planned
        category: Billing

      - id: energy-monitoring
        title: Energy Monitoring
        description: Native or third-party integrations for energy consumption monitoring.
        status: exploring
        category: Monitoring

      - id: post-paid
        title: Post-Paid Metering
        description: Exploration and implementation of post-paid metering capabilities.
        status: exploring
        category: Metering

  - version: MPM v2.0
    title: Scaling for the Future
    target: "2028"
    description: Evolve MPM into a platform capable of supporting large-scale operations — from off-grid operators to energy manufacturers.
    milestones:
      - id: plugin-isolation
        title: Tenant-level Plugin Isolation
        description: Opt-in/opt-out plugin configuration per tenant instance.
        status: exploring
        category: Multi-tenancy

      - id: inventory-mgmt
        title: Inventory & Deployment Management
        description: Tools for tracking inventory and managing device deployments.
        status: exploring
        category: Operations

      - id: multi-operator
        title: Multi-Operator Environments
        description: Support for large-scale, multi-operator deployments with isolated data.
        status: exploring
        category: Enterprise
---

<script setup>
import Roadmap from '@theme/components/Roadmap.vue'
</script>

<Roadmap />

# Application release controls

## Build and review
Install locked dependencies, compile frontend assets where present, run the application quality gate and inspect dependency advisories. Never commit .env, real data, or production keys.

## Deploy
Use an isolated staging database and environment-specific APP_KEY; set APP_DEBUG=false. Disable fixture seeders in shared environments. Use TLS, protected credentials, backup validation and a dedicated least-privilege database identity. Review migrations for destructive changes and compatibility. Confirm sessions, queues, logs and health endpoints.

## Recovery
Keep the previous immutable release available, verify the backup and rollback compatibility before schema changes. Do not blindly reverse migrations containing data changes. Validate authentication, authorization and key business invariants after rollout.

The CI configuration is a release gate, not evidence of actual production deployment or completed independent security assessment.

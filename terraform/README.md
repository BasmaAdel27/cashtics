# Cashtics AWS Deployment

This repository contains Terraform configurations to deploy the Cashtics Laravel application to AWS using Elastic Beanstalk with Docker containers.

## Architecture

The deployment creates the following AWS resources:

- **VPC** with public and private subnets across multiple AZs
- **Application Load Balancer** in public subnets
- **Elastic Beanstalk** environment in private subnets with single-container Docker deployment
- **RDS MySQL** database in private subnets
- **ElastiCache Redis** cluster for caching and sessions
- **SQS** queues for Laravel job processing
- **S3** buckets for file storage and application versions
- **Auto Scaling** configured to scale at 40% CPU utilization
- **Security Groups** with proper access controls

## Container Architecture

The application runs in a **single Docker container** that includes:
- **PHP 8.3-FPM** for Laravel backend
- **Nginx** web server for static assets and reverse proxy
- **Built frontend assets** (compiled CSS/JS from Vite)
- **Supervisor** for process management
- **Laravel queue workers** for background job processing

This approach provides:
- ✅ **Simplified deployment** - Single container to manage
- ✅ **Better performance** - No network overhead between frontend/backend
- ✅ **Optimized assets** - Built and cached frontend assets
- ✅ **Production-ready** - Proper caching and optimization

## Prerequisites

1. **AWS CLI** configured with appropriate credentials
2. **Terraform** >= 1.0 installed
3. **Docker** installed
4. **PHP** and **Composer** for local development

## Quick Start

1. Clone this repository and navigate to the project directory
2. Copy the Terraform variables file:
   ```bash
   cp terraform/terraform.tfvars.example terraform/terraform.tfvars
   ```
3. Edit `terraform/terraform.tfvars` with your specific values:
   - Set a secure `rds_password`
   - Choose appropriate `rds_instance_class` for your needs
   - Optionally set `ssl_certificate_arn` and `domain_name` for HTTPS
4. Run the deployment script:
   ```bash
   ./deploy.sh
   ```

## Manual Deployment Steps

If you prefer to deploy manually:

### 1. Infrastructure Setup

```bash
cd terraform
terraform init
terraform plan
terraform apply
```

### 2. Build Docker Image

```bash
docker build -t cashtics-app:latest .
```

### 3. Deploy to Elastic Beanstalk

Create `Dockerrun.aws.json`:
```json
{
  "AWSEBDockerrunVersion": "1",
  "Image": {
    "Name": "cashtics-app:latest",
    "Update": "true"
  },
  "Ports": [
    {
      "ContainerPort": "80"
    }
  ]
}
```

Create application version and deploy:
```bash
zip -r deployment.zip . -x "*.git*" "node_modules/*" "tests/*" "storage/logs/*" "terraform/*"
aws elasticbeanstalk create-application-version \
    --application-name cashtics \
    --version-label v$(date +%Y%m%d-%H%M%S) \
    --source-bundle S3Bucket="your-bucket",S3Key="deployment.zip"
```

## RDS Instance Classes

Choose the appropriate RDS instance class based on your needs:

- **db.t3.micro**: 1 vCPU, 1 GB RAM - Development/Testing
- **db.t3.small**: 2 vCPU, 2 GB RAM - Small production workloads
- **db.t3.medium**: 2 vCPU, 4 GB RAM - Medium production workloads
- **db.t3.large**: 2 vCPU, 8 GB RAM - Large production workloads
- **db.m5.large**: 2 vCPU, 8 GB RAM - Production (burstable performance)
- **db.m5.xlarge**: 4 vCPU, 16 GB RAM - High-performance production

## Environment Variables

The following environment variables are automatically configured:

- `DB_HOST`: RDS endpoint
- `DB_DATABASE`: Database name
- `DB_USERNAME`: Database username
- `DB_PASSWORD`: Database password
- `REDIS_HOST`: ElastiCache endpoint
- `SQS_QUEUE`: SQS queue URL
- `AWS_BUCKET`: S3 bucket name
- `CACHE_DRIVER`: redis
- `SESSION_DRIVER`: redis
- `QUEUE_CONNECTION`: sqs
- `FILESYSTEM_DISK`: s3

## Security Features

- RDS and ElastiCache in private subnets
- Beanstalk instances in private subnets
- Load balancer in public subnets
- Security groups with minimal required access
- Encrypted storage for RDS and ElastiCache
- S3 buckets with public access blocked

## Monitoring and Logging

- Enhanced health reporting enabled for Beanstalk
- RDS Performance Insights enabled
- CloudWatch logs for application monitoring
- Supervisor for process management in containers

## Scaling Configuration

- Auto Scaling based on CPU utilization (40% threshold)
- Scale up/down by 1 instance at a time
- Configurable min/max instance counts
- Multi-AZ deployment for high availability

## Cost Optimization

- No NAT Gateway (as requested)
- Burstable performance instances (t3.micro/small)
- Auto Scaling to optimize resource usage
- S3 lifecycle policies can be added for cost savings

## Cleanup

To destroy all resources:

```bash
cd terraform
terraform destroy
```

## Troubleshooting

1. **Container fails to start**: Check Beanstalk logs in AWS Console
2. **Database connection issues**: Verify security group rules and RDS endpoint
3. **Performance issues**: Consider upgrading RDS instance class
4. **SSL certificate**: Ensure certificate is in the same region as deployment

## Security Notes

- Change the default RDS password in `terraform.tfvars`
- Consider using AWS Secrets Manager for sensitive data
- Enable CloudTrail for audit logging
- Regular security updates for container images
- Monitor AWS Security Hub for recommendations

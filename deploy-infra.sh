#!/bin/bash

# Infrastructure deployment script for AWS resources

set -e

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Configuration
PROJECT_NAME="cashtics"
AWS_REGION="eu-west-1"

echo -e "${GREEN}Starting infrastructure deployment for $PROJECT_NAME...${NC}"

# Check if required tools are installed
command -v terraform >/dev/null 2>&1 || { echo -e "${RED}Terraform is required but not installed. Aborting.${NC}" >&2; exit 1; }
command -v aws >/dev/null 2>&1 || { echo -e "${RED}AWS CLI is required but not installed. Aborting.${NC}" >&2; exit 1; }

# Check if terraform directory exists
if [ ! -d "terraform" ]; then
    echo -e "${RED}Terraform directory not found. Please ensure you're running from the project root.${NC}"
    exit 1
fi

# Initialize Terraform
echo -e "${GREEN}Initializing Terraform...${NC}"
cd terraform
terraform init

# Plan Terraform deployment
echo -e "${GREEN}Planning Terraform deployment...${NC}"
terraform plan

# Apply Terraform configuration
echo -e "${YELLOW}Do you want to apply the Terraform configuration? (y/n): ${NC}"
read -r apply_terraform

if [[ $apply_terraform == [Yy]* ]]; then
    echo -e "${GREEN}Applying Terraform configuration...${NC}"

    # Run terraform apply and capture exit code
    if terraform apply -auto-approve; then
        echo -e "${GREEN}Terraform apply completed successfully!${NC}"
        TERRAFORM_SUCCESS=true
    else
        echo -e "${YELLOW}Terraform apply encountered issues, but let's check what was created...${NC}"
        TERRAFORM_SUCCESS=false
    fi

    # Try to get outputs even if terraform apply had issues
    echo -e "${GREEN}Attempting to get infrastructure outputs...${NC}"

    # Check if we can get outputs from terraform state
    if terraform output > /dev/null 2>&1; then
        echo -e "${GREEN}Successfully retrieved terraform outputs${NC}"

        # Try to get each output, with fallbacks for missing ones
        BEANSTALK_APP_NAME=$(terraform output -raw beanstalk_environment_name 2>/dev/null || echo "cashtics-env")
        LOAD_BALANCER_DNS=$(terraform output -raw load_balancer_dns_name 2>/dev/null || echo "")
        ECR_REPOSITORY_URL=$(terraform output -raw ecr_repository_url 2>/dev/null || echo "")
        AWS_ACCOUNT_ID=$(terraform output -raw aws_account_id 2>/dev/null || echo "")
        RDS_ENDPOINT=$(terraform output -raw rds_endpoint 2>/dev/null || echo "")
        RDS_PORT=$(terraform output -raw rds_port 2>/dev/null || echo "3306")
        S3_BUCKET_NAME=$(terraform output -raw s3_bucket_name 2>/dev/null || echo "")

        # Check if beanstalk environment exists, if not get from terraform state
        if [ -z "$BEANSTALK_APP_NAME" ] || [ "$BEANSTALK_APP_NAME" = "null" ]; then
            BEANSTALK_APP_NAME="cashtics-env"
        fi

        echo -e "${GREEN}Infrastructure outputs retrieved (some may be partial):${NC}"
        echo -e "${GREEN}Beanstalk Environment: $BEANSTALK_APP_NAME${NC}"
        echo -e "${GREEN}Load Balancer DNS: $LOAD_BALANCER_DNS${NC}"
        echo -e "${GREEN}ECR Repository: $ECR_REPOSITORY_URL${NC}"
        echo -e "${GREEN}RDS Endpoint: $RDS_ENDPOINT${NC}"
        echo -e "${GREEN}S3 Bucket: $S3_BUCKET_NAME${NC}"

        if [ "$TERRAFORM_SUCCESS" = false ]; then
            echo -e "${YELLOW}Note: Some infrastructure components may still be creating. Check AWS console.${NC}"
        fi

        # Create/update environment configuration file
        echo -e "${GREEN}Creating environment configuration file...${NC}"
        cd ..

        # Create .env.production file with infrastructure outputs
        cat > .env.production << EOF
# Production Environment Configuration
# Generated on $(date)

APP_NAME=Cashtics
APP_ENV=production
APP_DEBUG=false
APP_URL=http://$LOAD_BALANCER_DNS

# Database Configuration
DB_CONNECTION=mysql
DB_HOST=$RDS_ENDPOINT
DB_PORT=$RDS_PORT
DB_DATABASE=cashtics
DB_USERNAME=admin
DB_PASSWORD=$(cd terraform && terraform output -raw rds_password 2>/dev/null || echo "CHANGE_ME")

# Cache and Session Configuration
CACHE_DRIVER=redis
SESSION_DRIVER=redis
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=true

# Redis Configuration (Sidecar)
REDIS_HOST=redis
REDIS_PORT=6379

# Queue Configuration
QUEUE_CONNECTION=database

# AWS Configuration
AWS_DEFAULT_REGION=$AWS_REGION
AWS_BUCKET=$S3_BUCKET_NAME
FILESYSTEM_DISK=s3

# Leader Election Configuration
LEADER_ELECTION_ENABLED=true
LEADER_ELECTION_TTL=600

# Application Configuration
BROADCAST_CONNECTION=log
LOG_CHANNEL=stack
LOG_LEVEL=error

# Mail Configuration (configure as needed)
MAIL_MAILER=log
MAIL_HOST=127.0.0.1
MAIL_PORT=2525
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null
MAIL_FROM_ADDRESS="noreply@cashtics.com"
MAIL_FROM_NAME="Cashtics"

# Vite Configuration
VITE_APP_NAME="Cashtics"
EOF

        echo -e "${GREEN}Environment configuration saved to .env.production${NC}"
        echo -e "${YELLOW}Review and update .env.production as needed before deploying the application${NC}"

        # Save infrastructure outputs for application deployment
        cat > infrastructure-outputs.json << EOF
{
  "beanstalk_environment_name": "$BEANSTALK_APP_NAME",
  "load_balancer_dns_name": "$LOAD_BALANCER_DNS",
  "ecr_repository_url": "$ECR_REPOSITORY_URL",
  "aws_account_id": "$AWS_ACCOUNT_ID",
  "rds_endpoint": "$RDS_ENDPOINT",
  "rds_port": "$RDS_PORT",
  "s3_bucket_name": "$S3_BUCKET_NAME",
  "aws_region": "$AWS_REGION",
  "project_name": "$PROJECT_NAME"
}
EOF

        echo -e "${GREEN}Infrastructure outputs saved to infrastructure-outputs.json${NC}"

        if [ "$TERRAFORM_SUCCESS" = true ]; then
            echo -e "${GREEN}You can now run './deploy-app.sh' to deploy your application${NC}"
        else
            echo -e "${YELLOW}Infrastructure deployment had issues. Check AWS console and try deploying the application once Beanstalk environment is ready.${NC}"
        fi

    else
        echo -e "${RED}Could not retrieve terraform outputs. Infrastructure may not be ready yet.${NC}"
        echo -e "${YELLOW}Wait for the infrastructure to complete and run this script again.${NC}"
        cd ..
        exit 1
    fi

else
    echo -e "${YELLOW}Terraform deployment skipped.${NC}"
    cd ..
    exit 0
fi

cd ..

echo -e "${GREEN}Infrastructure deployment completed!${NC}"
echo -e "${YELLOW}Next steps:${NC}"
echo -e "${YELLOW}1. Review .env.production file${NC}"
echo -e "${YELLOW}2. Run './deploy-app.sh' to deploy your application${NC}"
